<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InventoryAdjustmentRequest;
use App\Models\Product;
use App\Services\AuditLogger;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\RedirectResponse;

class InventoryAdjustmentController extends Controller
{
    public function store(InventoryAdjustmentRequest $request, Product $product, InventoryService $inventory, AuditLogger $audit): RedirectResponse
    {
        $movement = $inventory->adjust(
            $product,
            $request->movementType(),
            $request->integer('quantity'),
            $request->validated('reason'),
            $request->user(),
        );

        $audit->log('inventory.adjusted', $product, "{$movement->type->label()} on {$product->sku}: {$movement->previous_quantity} → {$movement->new_quantity}.", [
            'movement_id' => $movement->id,
        ]);

        return redirect()->route('admin.products.show', $product)
            ->with('toast', "Stock updated from {$movement->previous_quantity} to {$movement->new_quantity}.");
    }
}
