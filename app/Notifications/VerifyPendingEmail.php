<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Sent to a customer's new email address. The address only replaces the
 * current one once the customer opens this signed link.
 */
class VerifyPendingEmail extends Notification
{
    use Queueable;

    public const int EXPIRES_MINUTES = 60;

    public function __construct(private int $userId, private string $pendingEmail) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute('account.email.confirm', now()->addMinutes(self::EXPIRES_MINUTES), [
            'user' => $this->userId,
            'hash' => sha1($this->pendingEmail),
        ]);

        return (new MailMessage)
            ->subject('Confirm your new email address')
            ->line('You asked to change the email address on your '.config('store.name').' account to this one.')
            ->action('Confirm new email address', $url)
            ->line('This link expires in '.self::EXPIRES_MINUTES.' minutes. If you did not ask for this, ignore this email and nothing will change.');
    }
}
