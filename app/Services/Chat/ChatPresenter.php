<?php

namespace App\Services\Chat;

use App\Enums\MessageSenderType;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAttachment;

/**
 * The JSON shape of chat data, shared by API responses and broadcasts.
 * Only what the chat window needs: no emails, phone numbers or addresses.
 */
class ChatPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function message(Message $message): array
    {
        $message->loadMissing(['attachments', 'sender:id,name,first_name']);

        return [
            'id' => $message->id,
            'conversation_id' => $message->conversation_id,
            'client_id' => $message->client_id,
            'sender_type' => $message->sender_type->value,
            'sender_id' => $message->user_id,
            'sender_name' => match ($message->sender_type) {
                MessageSenderType::Staff => ($message->sender?->first_name ?: 'Support').' · '.config('store.name'),
                MessageSenderType::Customer => $message->sender?->first_name ?: $message->sender?->name,
                MessageSenderType::System => null,
            },
            'type' => $message->type->value,
            'body' => $message->body,
            'attachments' => $message->attachments->map(fn (MessageAttachment $attachment): array => [
                'id' => $attachment->id,
                'name' => $attachment->original_name,
                'mime_type' => $attachment->mime_type,
                'size' => $attachment->size,
                'is_image' => $attachment->isImage(),
                'url' => $attachment->isImage() && $attachment->url
                    ? (str_starts_with($attachment->url, 'http') ? $attachment->url : asset($attachment->url))
                    : route('support.attachments.show', $attachment),
            ])->all(),
            'created_at' => $message->created_at->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function conversation(Conversation $conversation): array
    {
        return [
            'id' => $conversation->id,
            'subject' => $conversation->subject,
            'status' => $conversation->status->value,
            'status_label' => $conversation->status->label(),
            'assigned_to' => $conversation->assigned_to,
            'last_message_at' => $conversation->last_message_at?->toIso8601String(),
        ];
    }
}
