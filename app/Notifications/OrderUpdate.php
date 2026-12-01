<?php

namespace App\Notifications;

use App\Models\Order;
use App\Notifications\Concerns\TracksEmailDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Customer email for an order event, sent from the queue after the database
 * transaction commits. Events: placed, paid, payment_failed, status, cancelled, refunded.
 * Never includes card or payment credentials.
 */
class OrderUpdate extends Notification implements ShouldQueue
{
    use Queueable, TracksEmailDelivery;

    public int $tries = 5;

    /**
     * Skip the email quietly if the order was deleted before the queue sent it.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Order $order, public string $event, public ?string $detail = null)
    {
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * One email per order and event (status emails also key on the new status;
     * refunds key on the refunded amount so separate refunds each send).
     */
    public function dedupeKey(): ?string
    {
        return match ($this->event) {
            'status' => "order:{$this->order->id}:status:{$this->order->status->value}",
            'refunded', 'payment_failed' => null,
            default => "order:{$this->order->id}:{$this->event}",
        };
    }

    public function orderId(): ?int
    {
        return $this->order->id;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order->loadMissing('items');
        $store = config('store.name');
        $detail = $this->detail ? rtrim($this->detail, '.').'.' : null;

        [$subject, $headline, $lines, $showSummary] = match ($this->event) {
            'placed' => ["order {$order->number} received", 'We have received your order', [
                "Thanks for your order. Your items are reserved while you complete payment of {$order->money($order->grand_total)}.",
            ], true],
            'paid' => ["payment confirmed for order {$order->number}", 'Payment confirmed', [
                "We have received your payment of {$order->money($order->grand_total)}. Your order is confirmed and we are getting it ready.",
                'We will email you again when it ships.',
            ], true],
            'payment_failed' => ["payment for order {$order->number} did not go through", 'Your payment did not go through', array_filter([
                $detail ? "The payment provider said: {$detail}" : null,
                'Your items are still reserved for a short while. You can try again from your order page.',
            ]), false],
            'cancelled' => ["order {$order->number} cancelled", 'Your order has been cancelled', array_filter([
                "Order {$order->number} has been cancelled.",
                $detail,
                $order->payment_status->isPaid() ? 'If you paid, we will process your refund and email you when it is done.' : null,
            ]), false],
            'refunded' => ["refund for order {$order->number}", 'Your refund is on its way', [
                "We have refunded {$this->detail} for order {$order->number}.",
                'Depending on your bank it can take a few business days to appear.',
            ], false],
            default => ["order {$order->number} is now {$order->status->label()}", "Your order is now {$order->status->label()}", array_filter([
                "There is an update on order {$order->number}.",
                $detail,
            ]), false],
        };

        return (new MailMessage)
            ->subject("{$store}: {$subject}")
            ->markdown('mail.order-update', [
                'order' => $order,
                'headline' => $headline,
                'lines' => array_values($lines),
                'showSummary' => $showSummary,
                'url' => $order->customerUrl(),
                'buttonLabel' => $this->event === 'payment_failed' || ($this->event === 'placed' && $order->canBePaid()) ? 'Complete payment' : 'View your order',
                'buttonColor' => 'primary',
            ]);
    }
}
