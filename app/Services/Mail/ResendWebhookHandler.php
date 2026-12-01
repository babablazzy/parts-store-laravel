<?php

namespace App\Services\Mail;

use App\Models\EmailMessage;
use App\Models\EmailWebhookEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;

/**
 * Resend delivery webhooks. Resend signs webhooks with Svix: the signature is
 * an HMAC-SHA256 of "{svix-id}.{svix-timestamp}.{raw body}" keyed with the
 * base64 part of the "whsec_..." signing secret. Each event is processed once.
 */
class ResendWebhookHandler
{
    /**
     * Seconds a webhook timestamp may differ from now (replay protection).
     */
    private const int TOLERANCE = 300;

    /**
     * How far each status is along the delivery path; a status only moves forward.
     *
     * @var array<string, int>
     */
    private const array RANK = ['sending' => 0, 'sent' => 1, 'delayed' => 2, 'delivered' => 3, 'bounced' => 4, 'complained' => 4, 'failed' => 4];

    public function hasValidSignature(Request $request): bool
    {
        $secret = (string) config('services.resend.webhook_secret');
        $id = (string) $request->header('svix-id');
        $timestamp = (string) $request->header('svix-timestamp');
        $signatures = (string) $request->header('svix-signature');

        if ($secret === '' || $id === '' || ! ctype_digit($timestamp) || $signatures === '') {
            return false;
        }

        if (abs(time() - (int) $timestamp) > self::TOLERANCE) {
            return false;
        }

        $key = base64_decode(str_starts_with($secret, 'whsec_') ? substr($secret, 6) : $secret, true);

        if ($key === false) {
            return false;
        }

        $expected = base64_encode(hash_hmac('sha256', "{$id}.{$timestamp}.{$request->getContent()}", $key, true));

        foreach (explode(' ', $signatures) as $signature) {
            [$version, $value] = array_pad(explode(',', $signature, 2), 2, '');

            if ($version === 'v1' && hash_equals($expected, $value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handle(string $eventId, array $payload): void
    {
        $type = (string) ($payload['type'] ?? 'unknown');
        $messageId = (string) data_get($payload, 'data.email_id', '');

        try {
            $event = EmailWebhookEvent::create([
                'provider' => 'resend',
                'event_id' => mb_substr($eventId, 0, 100),
                'type' => mb_substr($type, 0, 60),
                'provider_message_id' => $messageId !== '' ? mb_substr($messageId, 0, 100) : null,
                // Keep only what is needed to understand the event; no message content.
                'payload' => ['type' => $type, 'created_at' => $payload['created_at'] ?? null, 'bounce' => data_get($payload, 'data.bounce')],
            ]);
        } catch (UniqueConstraintViolationException) {
            return;
        }

        $status = match ($type) {
            'email.sent' => 'sent',
            'email.delivered' => 'delivered',
            'email.delivery_delayed' => 'delayed',
            'email.bounced' => 'bounced',
            'email.complained' => 'complained',
            'email.failed' => 'failed',
            default => null,
        };

        if ($status !== null && $messageId !== '') {
            $message = EmailMessage::query()->where('provider_message_id', $messageId)->first();

            if ($message !== null && self::RANK[$status] >= (self::RANK[$message->status] ?? 0)) {
                $message->update([
                    'status' => $status,
                    'error' => in_array($status, ['bounced', 'complained', 'failed'], true) ? mb_substr((string) (data_get($payload, 'data.bounce.message') ?? $type), 0, 500) : $message->error,
                    'last_event_at' => now(),
                ]);
            }
        }

        $event->update(['processed_at' => now()]);
    }
}
