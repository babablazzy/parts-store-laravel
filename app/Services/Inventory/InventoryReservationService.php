<?php

namespace App\Services\Inventory;

use App\Enums\InventoryMovementType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Holds, releases and deducts stock for orders. Every method locks the product
 * rows it touches (in id order, to avoid deadlocks) and writes a ledger entry,
 * so stock never goes negative and two checkouts cannot sell the same unit.
 *
 * Lifecycle: reserve at placement, then deduct when paid or release when the
 * order is cancelled or its reservation expires; restock on cancel/return after deduction.
 */
class InventoryReservationService
{
    /**
     * @throws ValidationException when an item no longer has enough available stock.
     */
    public function reserve(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            foreach ($this->lockedItems($order) as [$item, $product]) {
                if (! $product->allow_backorders && $item->quantity > $product->availableQuantity()) {
                    throw ValidationException::withMessages([
                        'cart' => "Only {$product->availableQuantity()} of {$product->name} are available now. Update your cart to continue.",
                    ]);
                }

                $product->forceFill(['reserved_quantity' => $product->reserved_quantity + $item->quantity])->saveQuietly();
                $this->record($product, $order, InventoryMovementType::OrderReservation, 0, $item->quantity, "Reserved for order {$order->number}.");
            }
        });
    }

    /**
     * Free reserved units for an unpaid order that was cancelled or expired.
     */
    public function release(Order $order, ?User $user = null): void
    {
        DB::transaction(function () use ($order, $user): void {
            foreach ($this->lockedItems($order) as [$item, $product]) {
                $released = min($item->quantity, $product->reserved_quantity);
                $product->forceFill(['reserved_quantity' => $product->reserved_quantity - $released])->saveQuietly();
                $this->record($product, $order, InventoryMovementType::ReservationReleased, 0, -$released, "Reservation released for order {$order->number}.", $user);
            }
        });
    }

    /**
     * Turn the reservation into a sale once payment is confirmed.
     *
     * @param  bool  $wasReserved  False when the reservation had already been released (payment arrived after expiry).
     *
     * @throws ValidationException when $wasReserved is false and there is no longer enough stock.
     */
    public function deduct(Order $order, bool $wasReserved = true): void
    {
        DB::transaction(function () use ($order, $wasReserved): void {
            foreach ($this->lockedItems($order) as [$item, $product]) {
                if (! $wasReserved && ! $product->allow_backorders && $item->quantity > $product->availableQuantity()) {
                    throw ValidationException::withMessages(['stock' => "{$product->name} is no longer in stock."]);
                }

                $reservedChange = $wasReserved ? -min($item->quantity, $product->reserved_quantity) : 0;
                $stockChange = -min($item->quantity, max(0, $product->stock_quantity));

                $previous = $product->stock_quantity;
                $product->forceFill([
                    'stock_quantity' => $previous + $stockChange,
                    'reserved_quantity' => $product->reserved_quantity + $reservedChange,
                ])->saveQuietly();

                $this->record($product, $order, InventoryMovementType::OrderFulfillment, $stockChange, $reservedChange, "Sold on order {$order->number}.", null, $previous);
            }

            $order->forceFill(['stock_deducted' => true])->save();
        });
    }

    /**
     * Put sold units back on the shelf (paid order cancelled or returned).
     */
    public function restock(Order $order, ?User $user = null): void
    {
        DB::transaction(function () use ($order, $user): void {
            foreach ($this->lockedItems($order) as [$item, $product]) {
                $previous = $product->stock_quantity;
                $product->forceFill(['stock_quantity' => $previous + $item->quantity])->saveQuietly();
                $this->record($product, $order, InventoryMovementType::CustomerReturn, $item->quantity, 0, "Returned to stock from order {$order->number}.", $user, $previous);
            }

            $order->forceFill(['stock_deducted' => false])->save();
        });
    }

    /**
     * Order items with their products locked for update. Deleted products are skipped.
     *
     * @return array<int, array{0: OrderItem, 1: Product}>
     */
    private function lockedItems(Order $order): array
    {
        $items = $order->items()->whereNotNull('product_id')->orderBy('product_id')->get();
        $products = Product::query()
            ->whereIn('id', $items->pluck('product_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        return $items
            ->filter(fn (OrderItem $item): bool => $products->has($item->product_id))
            ->map(fn (OrderItem $item): array => [$item, $products[$item->product_id]])
            ->values()
            ->all();
    }

    private function record(Product $product, Order $order, InventoryMovementType $type, int $stockChange, int $reservedChange, string $reason, ?User $user = null, ?int $previous = null): void
    {
        $previous ??= $product->stock_quantity - $stockChange;

        $product->inventoryMovements()->create([
            'type' => $type,
            'quantity_change' => $stockChange,
            'previous_quantity' => $previous,
            'new_quantity' => $previous + $stockChange,
            'reserved_change' => $reservedChange,
            'reason' => $reason,
            'user_id' => $user?->id,
            'reference_type' => $order->getMorphClass(),
            'reference_id' => $order->id,
        ]);
    }
}
