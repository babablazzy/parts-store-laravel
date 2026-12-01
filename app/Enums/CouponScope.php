<?php

namespace App\Enums;

enum CouponScope: string
{
    case All = 'all';
    case Products = 'products';
    case Categories = 'categories';

    public function label(): string
    {
        return match ($this) {
            self::All => 'Whole order',
            self::Products => 'Selected products',
            self::Categories => 'Selected categories',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
