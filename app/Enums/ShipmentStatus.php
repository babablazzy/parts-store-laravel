<?php

namespace App\Enums;

/**
 * Internal shipment status, separate from the order's status. Carrier
 * statuses are mapped onto these only when they can be recognised reliably.
 */
enum ShipmentStatus: string
{
    case Pending = 'pending';
    case Created = 'created';
    case PickedUp = 'picked_up';
    case InTransit = 'in_transit';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case DeliveryFailed = 'delivery_failed';
    case Returned = 'returned';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Created => 'Shipment created',
            self::PickedUp => 'Picked up',
            self::InTransit => 'In transit',
            self::OutForDelivery => 'Out for delivery',
            self::Delivered => 'Delivered',
            self::DeliveryFailed => 'Delivery failed',
            self::Returned => 'Returned',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Created, self::PickedUp => 'brand',
            self::InTransit, self::OutForDelivery => 'violet',
            self::Delivered => 'green',
            self::DeliveryFailed, self::Returned => 'red',
            self::Cancelled => 'slate',
        };
    }

    /**
     * No further carrier updates are expected.
     */
    public function isFinal(): bool
    {
        return in_array($this, [self::Delivered, self::Returned, self::Cancelled], true);
    }

    /**
     * A shipment that still blocks creating another one for the same order.
     */
    public function isActive(): bool
    {
        return $this !== self::Cancelled;
    }

    /**
     * Status changes worth emailing the customer about.
     */
    public function notifiesCustomer(): bool
    {
        return in_array($this, [self::Created, self::OutForDelivery, self::Delivered, self::DeliveryFailed, self::Returned], true);
    }

    /**
     * Steps shown to customers as a progress bar.
     *
     * @return array<int, self>
     */
    public static function progressSteps(): array
    {
        return [self::Created, self::PickedUp, self::InTransit, self::OutForDelivery, self::Delivered];
    }

    /**
     * Statuses an administrator may set by hand (manual carriers, corrections).
     *
     * @return array<string, string>
     */
    public static function manualOptions(): array
    {
        return collect([self::Created, self::PickedUp, self::InTransit, self::OutForDelivery, self::Delivered, self::DeliveryFailed, self::Returned, self::Cancelled])
            ->mapWithKeys(fn (self $status): array => [$status->value => $status->label()])
            ->all();
    }
}
