<?php

namespace App\Enums;

enum ProductSort: string
{
    case Relevance = 'relevance';
    case Newest = 'newest';
    case PriceLowToHigh = 'price_asc';
    case PriceHighToLow = 'price_desc';
    case NameAToZ = 'name_asc';

    public function label(): string
    {
        return match ($this) {
            self::Relevance => 'Best match',
            self::Newest => 'Newest first',
            self::PriceLowToHigh => 'Price: low to high',
            self::PriceHighToLow => 'Price: high to low',
            self::NameAToZ => 'Name: A to Z',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $sort): array => [$sort->value => $sort->label()])->all();
    }
}
