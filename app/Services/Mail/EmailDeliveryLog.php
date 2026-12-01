<?php

namespace App\Services\Mail;

use App\Models\EmailMessage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Mail\SentMessage;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification;
use Throwable;
use WeakMap;

/**
 * Records every mail notification in email_messages and blocks duplicates.
 * Wired to the NotificationSending / NotificationSent / NotificationFailed events.
 */
class EmailDeliveryLog
{
    /**
     * Notification object => email_messages id, for the Sending → Sent hand-off in one process.
     *
     * @var WeakMap<Notification, int>
     */
    private WeakMap $ids;

    public function __construct()
    {
        $this->ids = new WeakMap;
    }

    /**
     * Whether the email should go out. Returns false for a duplicate of one already sent.
     */
    public function sending(object $notifiable, Notification $notification, string $channel): bool
    {
        if ($channel !== 'mail') {
            return true;
        }

        $key = method_exists($notification, 'dedupeKey') ? $notification->dedupeKey() : null;
        $attributes = [
            'notification' => class_basename($notification),
            'recipient' => mb_substr($this->recipient($notifiable, $notification), 0, 255),
            'order_id' => method_exists($notification, 'orderId') ? $notification->orderId() : null,
            'mailer' => config('mail.default'),
            'status' => 'sending',
            'error' => null,
        ];

        if ($key === null) {
            $this->ids[$notification] = EmailMessage::create($attributes)->id;

            return true;
        }

        try {
            $this->ids[$notification] = EmailMessage::create(['dedupe_key' => mb_substr($key, 0, 191)] + $attributes)->id;

            return true;
        } catch (UniqueConstraintViolationException) {
            $existing = EmailMessage::query()->where('dedupe_key', mb_substr($key, 0, 191))->first();

            // A failed earlier attempt may be retried; anything else is a duplicate.
            if ($existing === null || $existing->status !== 'failed') {
                return false;
            }

            $existing->update($attributes);
            $this->ids[$notification] = $existing->id;

            return true;
        }
    }

    public function sent(Notification $notification, string $channel, mixed $response): void
    {
        if ($channel !== 'mail' || ! isset($this->ids[$notification])) {
            return;
        }

        $message = $response instanceof SentMessage ? $response : null;

        EmailMessage::query()->whereKey($this->ids[$notification])->update([
            'status' => 'sent',
            'subject' => $message ? mb_substr((string) $message->getOriginalMessage()->getSubject(), 0, 255) : null,
            'provider_message_id' => $message && config('mail.default') === 'resend' ? mb_substr((string) $message->getMessageId(), 0, 100) : null,
            'sent_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function markFailed(Notification $notification, Throwable|string $error): void
    {
        $message = mb_substr($error instanceof Throwable ? $error->getMessage() : $error, 0, 500);
        $key = method_exists($notification, 'dedupeKey') ? $notification->dedupeKey() : null;

        $query = match (true) {
            isset($this->ids[$notification]) => EmailMessage::query()->whereKey($this->ids[$notification]),
            $key !== null => EmailMessage::query()->where('dedupe_key', mb_substr($key, 0, 191)),
            default => EmailMessage::query()->where('notification', class_basename($notification))->where('status', 'sending')->latest('id')->limit(1),
        };

        $query->update(['status' => 'failed', 'error' => $message, 'updated_at' => now()]);
    }

    private function recipient(object $notifiable, Notification $notification): string
    {
        $route = $notifiable instanceof AnonymousNotifiable
            ? $notifiable->routeNotificationFor('mail', $notification)
            : (method_exists($notifiable, 'routeNotificationFor') ? $notifiable->routeNotificationFor('mail', $notification) : null);

        if (is_array($route)) {
            $first = array_key_first($route);

            return is_string($first) ? $first : (string) ($route[$first] ?? '');
        }

        return (string) ($route ?? '');
    }
}
