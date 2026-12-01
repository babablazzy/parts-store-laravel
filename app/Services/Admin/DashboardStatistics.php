<?php

namespace App\Services\Admin;

use App\Enums\ProductStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

/**
 * Catalogue figures for the admin dashboard. No sales data exists yet, so none is shown.
 */
class DashboardStatistics
{
    /**
     * @return array{total: int, active: int, draft: int, out_of_stock: int, low_stock: int, categories: int, brands: int, inventory_value: string, products_without_cost: int}
     */
    public function summary(): array
    {
        $statusCounts = Product::query()
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        // Inventory is valued at cost. Products without a cost price are counted separately, never valued at retail.
        $valuation = Product::query()
            ->whereNotNull('cost_price')
            ->where('stock_quantity', '>', 0)
            ->selectRaw('COALESCE(SUM(cost_price * stock_quantity), 0) as value')
            ->value('value');

        return [
            'total' => (int) $statusCounts->sum(),
            'active' => (int) ($statusCounts[ProductStatus::Active->value] ?? 0),
            'draft' => (int) ($statusCounts[ProductStatus::Draft->value] ?? 0),
            'out_of_stock' => Product::query()->outOfStock()->count(),
            'low_stock' => Product::query()->lowStock()->count(),
            'categories' => Category::query()->count(),
            'brands' => Brand::query()->count(),
            'inventory_value' => number_format((float) $valuation, 2, '.', ''),
            'products_without_cost' => Product::query()->whereNull('cost_price')->where('stock_quantity', '>', 0)->count(),
        ];
    }
}
