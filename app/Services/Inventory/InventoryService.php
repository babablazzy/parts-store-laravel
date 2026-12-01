<?php

namespace App\Services\Inventory;

use App\Enums\InventoryMovementType;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The only place stock levels change. Every change writes an InventoryMovement
 * so the stock history always explains the current quantity.
 */
class InventoryService
{
    /**
     * @param  int  $quantity  Units to add or remove, or the new total for corrections.
     *
     * @throws ValidationException when the change would take stock below zero.
     */
    public function adjust(Product $product, InventoryMovementType $type, int $quantity, ?string $reason, ?User $user): InventoryMovement
    {
        return DB::transaction(function () use ($product, $type, $quantity, $reason, $user): InventoryMovement {
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);
            $previous = $locked->stock_quantity;

            $new = match ($type->direction()) {
                1 => $previous + $quantity,
                -1 => $previous - $quantity,
                default => $quantity,
            };

            if ($new < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$previous} in stock. This change would take stock below zero.",
                ]);
            }

            $locked->forceFill(['stock_quantity' => $new])->saveQuietly();
            $product->setAttribute('stock_quantity', $new);

            return $locked->inventoryMovements()->create([
                'type' => $type,
                'quantity_change' => $new - $previous,
                'previous_quantity' => $previous,
                'new_quantity' => $new,
                'reason' => $reason,
                'user_id' => $user?->id,
            ]);
        });
    }

    public function recordOpeningStock(Product $product, int $quantity, ?User $user): ?InventoryMovement
    {
        if ($quantity <= 0) {
            return null;
        }

        return $product->inventoryMovements()->create([
            'type' => InventoryMovementType::OpeningStock,
            'quantity_change' => $quantity,
            'previous_quantity' => 0,
            'new_quantity' => $quantity,
            'reason' => 'Initial stock when the product was created.',
            'user_id' => $user?->id,
        ]);
    }
}
