<?php

namespace App\Enums;

enum ProductCondition: string
{
    case New = 'new';
    case Refurbished = 'refurbished';
    case Used = 'used';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Brand New',
            self::Refurbished => 'Refurbished',
            self::Used => 'Used (Tested)',
        };
    }
}
