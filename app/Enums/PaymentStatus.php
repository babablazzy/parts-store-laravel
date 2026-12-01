<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Successful = 'successful';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case PartiallyRefunded = 'partially_refunded';

    public function label(): string
    {
        return match ($this) {
            self::PartiallyRefunded => 'Partially refunded',
            default => ucfirst($this->value),
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Pending, self::Processing => 'amber',
            self::Successful => 'green',
            self::Failed => 'red',
            self::Cancelled => 'slate',
            self::Refunded, self::PartiallyRefunded => 'violet',
        };
    }

    public function isPaid(): bool
    {
        return in_array($this, [self::Successful, self::PartiallyRefunded, self::Refunded], true);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $status): array => [$status->value => $status->label()])->all();
    }
}
