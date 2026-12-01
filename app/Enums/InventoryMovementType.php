<?php

namespace App\Enums;

enum InventoryMovementType: string
{
    case OpeningStock = 'opening_stock';
    case StockAddition = 'stock_addition';
    case StockReduction = 'stock_reduction';
    case DamagedStock = 'damaged_stock';
    case Correction = 'correction';
    case Import = 'import';
    case OrderReservation = 'order_reservation';
    case ReservationReleased = 'reservation_released';
    case OrderFulfillment = 'order_fulfillment';
    case CustomerReturn = 'customer_return';

    public function label(): string
    {
        return match ($this) {
            self::OpeningStock => 'Opening stock',
            self::StockAddition => 'Stock addition',
            self::StockReduction => 'Stock reduction',
            self::DamagedStock => 'Damaged stock',
            self::Correction => 'Correction',
            self::Import => 'CSV import',
            self::OrderReservation => 'Reserved for order',
            self::ReservationReleased => 'Reservation released',
            self::OrderFulfillment => 'Order fulfilled',
            self::CustomerReturn => 'Returned / cancelled order',
        };
    }

    /**
     * Whether the entered quantity adds to (1), removes from (-1) or replaces (0) the current stock.
     * Reservations do not change stock on hand (they change the reserved amount).
     */
    public function direction(): int
    {
        return match ($this) {
            self::OpeningStock, self::StockAddition, self::CustomerReturn => 1,
            self::StockReduction, self::DamagedStock, self::OrderFulfillment => -1,
            self::Correction, self::Import, self::OrderReservation, self::ReservationReleased => 0,
        };
    }

    /**
     * Movement types an admin can choose when adjusting stock manually.
     *
     * @return array<string, string>
     */
    public static function adjustmentOptions(): array
    {
        return collect([self::StockAddition, self::StockReduction, self::DamagedStock, self::Correction])
            ->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])
            ->all();
    }
}
