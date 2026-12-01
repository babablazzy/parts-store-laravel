<?php

namespace Tests\Feature\Admin;

use App\Enums\StockStatus;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class InventoryAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['stock_addition', 5, 15, 5])]
    #[TestWith(['stock_reduction', 4, 6, -4])]
    #[TestWith(['damaged_stock', 1, 9, -1])]
    #[TestWith(['correction', 7, 7, -3])]
    public function test_adjustments_update_stock_and_record_history(string $type, int $quantity, int $expectedStock, int $expectedChange): void
    {
        $manager = User::factory()->admin()->create();
        $product = Product::factory()->create(['stock_quantity' => 10]);

        $this->actingAs($manager)
            ->post(route('admin.products.inventory-adjustments.store', $product), ['type' => $type, 'quantity' => $quantity, 'reason' => 'Stock count'])
            ->assertRedirect(route('admin.products.show', $product));

        $this->assertSame($expectedStock, $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'type' => $type,
            'quantity_change' => $expectedChange,
            'previous_quantity' => 10,
            'new_quantity' => $expectedStock,
            'reason' => 'Stock count',
            'user_id' => $manager->id,
        ]);
    }

    public function test_stock_cannot_go_below_zero(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 2]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.products.inventory-adjustments.store', $product), ['type' => 'stock_reduction', 'quantity' => 5, 'reason' => 'Sold offline'])
            ->assertSessionHasErrors(['quantity' => 'Only 2 in stock. This change would take stock below zero.']);

        $this->assertSame(2, $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_a_reason_is_required(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.products.inventory-adjustments.store', $product), ['type' => 'stock_addition', 'quantity' => 1])
            ->assertSessionHasErrors(['reason' => 'Give a reason so the stock history explains this change.']);
    }

    public function test_customers_cannot_adjust_stock(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 10]);

        $this->actingAs(User::factory()->create())
            ->post(route('admin.products.inventory-adjustments.store', $product), ['type' => 'stock_addition', 'quantity' => 5, 'reason' => 'x'])
            ->assertForbidden();

        $this->assertSame(10, $product->fresh()->stock_quantity);
    }

    public function test_low_stock_uses_the_products_own_threshold_and_backorders(): void
    {
        $this->assertSame(StockStatus::LowStock, Product::factory()->make(['stock_quantity' => 8, 'low_stock_threshold' => 10])->stockStatus());
        $this->assertSame(StockStatus::InStock, Product::factory()->make(['stock_quantity' => 8, 'low_stock_threshold' => 2])->stockStatus());
        $this->assertSame(StockStatus::Backorder, Product::factory()->make(['stock_quantity' => 0, 'allow_backorders' => true])->stockStatus());
    }
}
