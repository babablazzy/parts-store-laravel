<?php

namespace App\Services\Chat;

use App\Contracts\MediaStorage;
use App\Enums\ConversationStatus;
use App\Enums\MessageSenderType;
use App\Enums\MessageType;
use App\Enums\Permission;
use App\Events\Chat\ConversationUpdated;
use App\Events\Chat\MessageSent;
use App\Events\Chat\MessagesRead;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Support conversations: starting them, sending messages (with optional
 * attachment), read receipts and resolution. Every new message is
 * broadcast on the conversation's private channel.
 */
class ChatService
{
    /**
     * File types allowed in chat, by extension => MIME type.
     *
     * @var array<string, string>
     */
    public const array ALLOWED_FILES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'pdf' => 'application/pdf',
    ];

    private const string STAFF_ONLINE_KEY = 'support.staff-online';

    public function __construct(private MediaStorage $media, private AuditLogger $audit) {}

    public function isStaff(User $user): bool
    {
        return $user->hasPermission(Permission::ManageSupportChat);
    }

    /**
     * @throws ValidationException
     */
    public function start(User $customer, ?string $subject, ?string $body, ?UploadedFile $file = null, ?string $clientId = null): Conversation
    {
        $conversation = DB::transaction(function () use ($customer, $subject): Conversation {
            $conversation = Conversation::create([
                'user_id' => $customer->id,
                'subject' => filled($subject) ? mb_substr(trim($subject), 0, 150) : null,
                'status' => ConversationStatus::Open,
                'last_message_at' => now(),
            ]);
            $conversation->participants()->create(['user_id' => $customer->id, 'role' => 'customer']);

            return $conversation;
        });

        $this->send($conversation, $customer, $body, $file, $clientId);

        return $conversation->refresh();
    }

    /**
     * Send a message. Repeating a request with the same client id returns the
     * first message instead of a duplicate (safe retries after a dropped connection).
     *
     * @throws ValidationException
     */
    public function send(Conversation $conversation, User $sender, ?string $body, ?UploadedFile $file = null, ?string $clientId = null): Message
    {
        $body = $body !== null ? trim($body) : null;

        if (($body === null || $body === '') && $file === null) {
            throw ValidationException::withMessages(['body' => 'Type a message or attach a file.']);
        }

        if ($clientId !== null && ($existing = $conversation->messages()->where('client_id', $clientId)->first()) !== null) {
            return $existing;
        }

        $isCustomer = $conversation->user_id === $sender->id;

        if (! $isCustomer && ! $this->isStaff($sender)) {
            throw ValidationException::withMessages(['body' => 'You cannot post in this conversation.']);
        }

        $attachment = $file !== null ? $this->storeAttachment($file, $conversation) : null;

        try {
            $message = DB::transaction(function () use ($conversation, $sender, $body, $attachment, $clientId, $isCustomer): Message {
                $message = $conversation->messages()->create([
                    'user_id' => $sender->id,
                    'sender_type' => $isCustomer ? MessageSenderType::Customer : MessageSenderType::Staff,
                    'type' => $attachment === null ? MessageType::Text : ($attachment['is_image'] ? MessageType::Image : MessageType::File),
                    'body' => $body === '' ? null : $body,
                    'client_id' => $clientId,
                ]);

                if ($attachment !== null) {
                    $message->attachments()->create(collect($attachment)->except('is_image')->all());
                }

                $updates = ['last_message_at' => now()];

                if ($isCustomer && $conversation->status === ConversationStatus::Resolved) {
                    $updates += ['status' => ConversationStatus::Open, 'resolved_at' => null];
                }

                if (! $isCustomer && $conversation->assigned_to === null) {
                    $updates['assigned_to'] = $sender->id;
                }

                $conversation->update($updates);
                $this->participant($conversation, $sender, $isCustomer ? 'customer' : 'staff')
                    ->update(['last_read_message_id' => $message->id, 'last_read_at' => now()]);

                return $message;
            });
        } catch (UniqueConstraintViolationException) {
            return $conversation->messages()->where('client_id', $clientId)->firstOrFail();
        }

        MessageSent::dispatch($message);

        return $message;
    }

    /**
     * Messages after a given id (for loading history and catching up after a reconnect).
     *
     * @return Collection<int, Message>
     */
    public function messagesAfter(Conversation $conversation, int $afterId = 0, int $limit = 100): Collection
    {
        return $conversation->messages()
            ->where('id', '>', $afterId)
            ->with(['attachments', 'sender:id,name,first_name'])
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, Message>
     */
    public function latestMessages(Conversation $conversation, int $limit = 50): Collection
    {
        return Message::query()
            ->where('conversation_id', $conversation->id)
            ->with(['attachments', 'sender:id,name,first_name'])
            ->latest('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();
    }

    public function markRead(Conversation $conversation, User $reader, int $upToMessageId): void
    {
        $isCustomer = $conversation->user_id === $reader->id;
        $lastId = (int) $conversation->messages()->where('id', '<=', $upToMessageId)->max('id');

        if ($lastId === 0) {
            return;
        }

        $participant = $this->participant($conversation, $reader, $isCustomer ? 'customer' : 'staff');

        if ($participant->last_read_message_id !== null && $participant->last_read_message_id >= $lastId) {
            return;
        }

        $participant->update(['last_read_message_id' => $lastId, 'last_read_at' => now()]);
        MessagesRead::dispatch($conversation->id, $isCustomer ? 'customer' : 'staff', $lastId);
    }

    /**
     * Highest message id the other side has read (customer sees staff reads and vice versa).
     */
    public function readByOtherSide(Conversation $conversation, User $viewer): ?int
    {
        $otherRole = $conversation->user_id === $viewer->id ? 'staff' : 'customer';

        return $conversation->participants()->where('role', $otherRole)->max('last_read_message_id');
    }

    /**
     * Unread messages for a viewer: messages from the other side after their last read.
     */
    public function unreadCount(Conversation $conversation, User $viewer): int
    {
        $isCustomer = $conversation->user_id === $viewer->id;
        $lastRead = $isCustomer
            ? (int) $conversation->participants()->where('user_id', $viewer->id)->value('last_read_message_id')
            : (int) $conversation->participants()->where('role', 'staff')->max('last_read_message_id');

        // Customers count staff replies; staff count customer messages.
        $from = $isCustomer ? MessageSenderType::Staff : MessageSenderType::Customer;

        return $conversation->messages()->where('id', '>', $lastRead)->where('sender_type', $from)->count();
    }

    public function setStatus(Conversation $conversation, ConversationStatus $status, User $staff): Conversation
    {
        if ($conversation->status === $status) {
            return $conversation;
        }

        $conversation->update(['status' => $status, 'resolved_at' => $status === ConversationStatus::Resolved ? now() : null]);
        $this->systemMessage($conversation, $status === ConversationStatus::Resolved ? 'This conversation was marked as resolved. Reply any time to reopen it.' : 'This conversation was reopened.');
        $this->audit->log('support.conversation_'.$status->value, $conversation, "Conversation #{$conversation->id} {$status->label()} by {$staff->name}.");
        ConversationUpdated::dispatch($conversation);

        return $conversation;
    }

    /**
     * Staff inbox pages call this every minute while open.
     */
    public function staffHeartbeat(): void
    {
        Cache::put(self::STAFF_ONLINE_KEY, now()->timestamp, now()->addMinutes(3));
    }

    public function isSupportOnline(): bool
    {
        $last = Cache::get(self::STAFF_ONLINE_KEY);

        return is_int($last) && $last >= now()->subMinutes(2)->timestamp;
    }

    private function systemMessage(Conversation $conversation, string $text): Message
    {
        $message = $conversation->messages()->create([
            'sender_type' => MessageSenderType::System,
            'type' => MessageType::System,
            'body' => $text,
        ]);

        MessageSent::dispatch($message);

        return $message;
    }

    private function participant(Conversation $conversation, User $user, string $role): ConversationParticipant
    {
        return $conversation->participants()->firstOrCreate(['user_id' => $user->id], ['role' => $role]);
    }

    /**
     * Images go to the media store (Cloudinary when configured); PDFs stay on the private disk.
     *
     * @return array{disk: string, path: string, url: ?string, original_name: string, mime_type: string, size: int, width: ?int, height: ?int, is_image: bool}
     *
     * @throws ValidationException
     */
    private function storeAttachment(UploadedFile $file, Conversation $conversation): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mime = (string) $file->getMimeType();

        if (! isset(self::ALLOWED_FILES[$extension]) || self::ALLOWED_FILES[$extension] !== $mime) {
            throw ValidationException::withMessages(['attachment' => 'Send a JPG, PNG or WebP image, or a PDF.']);
        }

        if ($file->getSize() > (int) config('store.chat.max_attachment_kb') * 1024) {
            throw ValidationException::withMessages(['attachment' => 'Files must be '.((int) config('store.chat.max_attachment_kb') / 1024).' MB or smaller.']);
        }

        $name = mb_substr(preg_replace('/[^\pL\pN._ -]+/u', '_', $file->getClientOriginalName()) ?: 'file.'.$extension, 0, 255);

        if (str_starts_with($mime, 'image/')) {
            $stored = $this->media->store($file, 'chat');

            return [
                'disk' => $stored->disk,
                'path' => (string) ($stored->publicId ?? $stored->path),
                'url' => $stored->url,
                'original_name' => $name,
                'mime_type' => $mime,
                'size' => (int) $file->getSize(),
                'width' => $stored->width,
                'height' => $stored->height,
                'is_image' => true,
            ];
        }

        $path = $file->storeAs("chat/{$conversation->id}", Str::uuid().'.'.$extension, 'local');

        return [
            'disk' => 'local',
            'path' => (string) $path,
            'url' => null,
            'original_name' => $name,
            'mime_type' => $mime,
            'size' => (int) $file->getSize(),
            'width' => null,
            'height' => null,
            'is_image' => false,
        ];
    }
}
