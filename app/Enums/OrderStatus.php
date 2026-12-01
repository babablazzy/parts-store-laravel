<?php

namespace App\Enums;

/**
 * Fulfilment lifecycle. Kept separate from PaymentStatus: a paid order is
 * "confirmed", not shipped.
 */
enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case ReadyForDispatch = 'ready_for_dispatch';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Pending payment',
            self::Confirmed => 'Confirmed',
            self::Processing => 'Processing',
            self::ReadyForDispatch => 'Ready for dispatch',
            self::Shipped => 'Shipped',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
            self::Returned => 'Returned',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::PendingPayment => 'amber',
            self::Confirmed, self::Processing => 'brand',
            self::ReadyForDispatch, self::Shipped => 'violet',
            self::Delivered => 'green',
            self::Cancelled, self::Returned => 'slate',
        };
    }

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PendingPayment => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Processing, self::Cancelled],
            self::Processing => [self::ReadyForDispatch, self::Cancelled],
            self::ReadyForDispatch => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered, self::Returned],
            self::Delivered => [self::Returned],
            self::Cancelled, self::Returned => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    /**
     * Statuses a customer sees as the steps of their order.
     *
     * @return array<int, self>
     */
    public static function progressSteps(): array
    {
        return [self::Confirmed, self::Processing, self::ReadyForDispatch, self::Shipped, self::Delivered];
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $status): array => [$status->value => $status->label()])->all();
    }
}
