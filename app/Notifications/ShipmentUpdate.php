<?php

namespace App\Notifications;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Notifications\Concerns\TracksEmailDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Customer email when a shipment reaches a meaningful status (created,
 * out for delivery, delivered, delivery failed, returned). Sent once per status.
 */
class ShipmentUpdate extends Notification implements ShouldQueue
{
    use Queueable, TracksEmailDelivery;

    public int $tries = 5;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Shipment $shipment, public ShipmentStatus $status)
    {
        $this->afterCommit();
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Used by the email log to avoid sending the same update twice.
     */
    public function dedupeKey(): ?string
    {
        return "shipment:{$this->shipment->id}:{$this->status->value}";
    }

    public function orderId(): ?int
    {
        return $this->shipment->order_id;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $shipment = $this->shipment->loadMissing('order');
        $order = $shipment->order;

        $headline = match ($this->status) {
            ShipmentStatus::Created => 'Your order is on its way',
            ShipmentStatus::OutForDelivery => 'Your order is out for delivery',
            ShipmentStatus::Delivered => 'Your order has been delivered',
            ShipmentStatus::DeliveryFailed => 'We could not deliver your order',
            ShipmentStatus::Returned => 'Your parcel is being returned to us',
            default => "Delivery update: {$this->status->label()}",
        };

        return (new MailMessage)
            ->subject(config('store.name').": {$headline} ({$order->number})")
            ->markdown('mail.shipment-update', [
                'order' => $order,
                'shipment' => $shipment,
                'status' => $this->status,
                'headline' => $headline,
                'url' => $order->customerUrl(),
            ]);
    }
}
