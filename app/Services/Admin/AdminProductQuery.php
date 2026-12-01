<?php

namespace App\Services\Admin;

use App\Enums\StockStatus;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Server-side search, filtering, sorting and pagination for the admin product table.
 */
class AdminProductQuery
{
    /**
     * Sortable columns exposed to the table header links.
     *
     * @var array<string, string>
     */
    public const array SORTABLE = [
        'name' => 'products.name',
        'sku' => 'products.sku',
        'price' => 'products.price',
        'stock' => 'products.stock_quantity',
        'updated' => 'products.updated_at',
    ];

    /**
     * @param  array<string, mixed>  $filters  Validated query string values.
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginate(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = Product::query()->with(['brand:id,name', 'category:id,name', 'productType:id,name', 'primaryImage']);

        if (filled($filters['q'] ?? null)) {
            $term = '%'.addcslashes(trim($filters['q']), '%_\\').'%';
            $query->where(fn (Builder $query) => $query
                ->where('products.name', 'like', $term)
                ->orWhere('products.sku', 'like', $term)
                ->orWhere('products.mpn', 'like', $term));
        }

        foreach (['category_id', 'brand_id', 'product_type_id', 'status'] as $column) {
            if (filled($filters[$column] ?? null)) {
                $query->where("products.{$column}", $filters[$column]);
            }
        }

        if (filled($filters['min_price'] ?? null)) {
            $query->where('products.price', '>=', $filters['min_price']);
        }

        if (filled($filters['max_price'] ?? null)) {
            $query->where('products.price', '<=', $filters['max_price']);
        }

        match (StockStatus::tryFrom((string) ($filters['stock'] ?? ''))) {
            StockStatus::OutOfStock => $query->outOfStock()->where('products.allow_backorders', false),
            StockStatus::Backorder => $query->outOfStock()->where('products.allow_backorders', true),
            StockStatus::LowStock => $query->lowStock(),
            StockStatus::InStock => $query->where('products.stock_quantity', '>', 0),
            null => null,
        };

        $sort = self::SORTABLE[$filters['sort'] ?? 'updated'] ?? self::SORTABLE['updated'];
        $direction = ($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sort, $direction)->orderBy('products.id', $direction)->paginate($perPage)->withQueryString();
    }
}
