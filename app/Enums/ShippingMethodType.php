<?php

namespace App\Enums;

enum ShippingMethodType: string
{
    case FlatRate = 'flat_rate';
    case LocalDelivery = 'local_delivery';
    case Pickup = 'pickup';

    public function label(): string
    {
        return match ($this) {
            self::FlatRate => 'Flat rate (+ weight)',
            self::LocalDelivery => 'Local delivery',
            self::Pickup => 'Store pickup',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])->all();
    }
}
