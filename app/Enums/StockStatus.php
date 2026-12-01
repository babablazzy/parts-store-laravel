<?php

namespace App\Enums;

/**
 * Availability derived from a product's stock quantity, threshold and backorder setting.
 */
enum StockStatus: string
{
    case InStock = 'in_stock';
    case LowStock = 'low_stock';
    case OutOfStock = 'out_of_stock';
    case Backorder = 'backorder';

    public static function fromQuantity(int $quantity, ?int $lowStockThreshold = null, bool $allowBackorders = false): self
    {
        $lowStockThreshold ??= (int) config('store.low_stock_threshold');

        return match (true) {
            $quantity <= 0 && $allowBackorders => self::Backorder,
            $quantity <= 0 => self::OutOfStock,
            $quantity <= $lowStockThreshold => self::LowStock,
            default => self::InStock,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::InStock => 'In stock',
            self::LowStock => 'Low stock',
            self::OutOfStock => 'Out of stock',
            self::Backorder => 'Available on backorder',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::InStock => 'green',
            self::LowStock => 'amber',
            self::OutOfStock => 'red',
            self::Backorder => 'violet',
        };
    }

    public function isPurchasable(): bool
    {
        return $this !== self::OutOfStock;
    }

    /**
     * schema.org availability URL for structured data.
     */
    public function schemaAvailability(): string
    {
        return match ($this) {
            self::InStock, self::LowStock => 'https://schema.org/InStock',
            self::OutOfStock => 'https://schema.org/OutOfStock',
            self::Backorder => 'https://schema.org/BackOrder',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $status): array => [$status->value => $status->label()])->all();
    }
}
