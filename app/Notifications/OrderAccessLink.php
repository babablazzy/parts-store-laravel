<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Concerns\TracksEmailDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent from the order lookup form: a link back to the order page.
 */
class OrderAccessLink extends Notification implements ShouldQueue
{
    use Queueable, TracksEmailDelivery;

    public int $tries = 5;

    /**
     * Skip the email quietly if the order was deleted before the queue sent it.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Order $order) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function orderId(): ?int
    {
        return $this->order->id;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(config('store.name').": your order {$this->order->number}")
            ->markdown('mail.order-access-link', ['order' => $this->order, 'url' => $this->order->customerUrl()]);
    }
}
