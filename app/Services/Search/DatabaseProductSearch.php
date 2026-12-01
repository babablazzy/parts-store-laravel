<?php

namespace App\Services\Search;

use App\Contracts\ProductSearch;
use App\Data\ProductFilters;
use App\Enums\ProductSort;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCompatibility;
use App\Models\ProductSpecification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * MySQL LIKE-based product search over names, part numbers, brands, categories,
 * specification values and compatible TV models. MySQL stays the source of
 * truth; a Scout/Meilisearch driver can replace this class behind ProductSearch.
 */
class DatabaseProductSearch implements ProductSearch
{
    /**
     * The price a customer pays: the sale price when it is lower than the regular price.
     */
    public const string EFFECTIVE_PRICE = 'CASE WHEN products.sale_price IS NOT NULL AND products.sale_price < products.price THEN products.sale_price ELSE products.price END';

    public function paginate(ProductFilters $filters, int $perPage): LengthAwarePaginator
    {
        $query = Product::query()->published()->withCardData();

        $this->applySearch($query, $filters->search);
        $this->applyFilters($query, $filters);
        $this->applySort($query, $filters->sort, $filters->search);

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Quick matches for the search box: name, SKU, MPN and brand only, best matches first.
     *
     * @return Collection<int, Product>
     */
    public function suggest(string $term, int $limit = 6): Collection
    {
        $like = $this->likeTerm($term);
        $prefix = addcslashes(trim($term), '%_\\').'%';

        return Product::query()
            ->published()
            ->withCardData()
            ->where(fn (Builder $query) => $query
                ->where('products.name', 'like', $like)
                ->orWhere('products.sku', 'like', $like)
                ->orWhere('products.mpn', 'like', $like)
                ->orWhereIn('products.brand_id', Brand::select('id')->where('name', 'like', $like)))
            ->orderByRaw('CASE WHEN products.sku LIKE ? OR products.mpn LIKE ? THEN 0 WHEN products.name LIKE ? THEN 1 ELSE 2 END', [$prefix, $prefix, $prefix])
            ->orderBy('products.name')
            ->limit($limit)
            ->get();
    }

    /**
     * Every word must match somewhere: name, SKU, MPN, brand, category, a
     * specification value, or a compatible model / panel / chassis / board
     * number. Part numbers also match with dashes, spaces and dots ignored,
     * so "EAX-6720 9001" finds "EAX67209001".
     *
     * @param  Builder<Product>  $query
     */
    private function applySearch(Builder $query, ?string $search): void
    {
        foreach ($this->tokens($search) as $token) {
            $like = $this->likeTerm($token);
            $compact = self::compact($token);
            $compactLike = '%'.addcslashes($compact, '%_\\').'%';

            $query->where(function (Builder $query) use ($like, $compact, $compactLike): void {
                $query->where('products.name', 'like', $like)
                    ->orWhere('products.sku', 'like', $like)
                    ->orWhere('products.mpn', 'like', $like)
                    ->orWhereIn('products.brand_id', Brand::select('id')->where('name', 'like', $like))
                    ->orWhereIn('products.category_id', Category::select('id')->where('name', 'like', $like))
                    ->orWhereIn('products.id', ProductSpecification::select('product_id')->where('value', 'like', $like))
                    ->orWhereIn('products.id', ProductCompatibility::select('product_id')->where(fn (Builder $compat) => $compat
                        ->where('model_number', 'like', $like)
                        ->orWhere('panel_model', 'like', $like)
                        ->orWhere('chassis_number', 'like', $like)
                        ->orWhere('board_number', 'like', $like)
                        ->orWhere('manufacturer', 'like', $like)));

                // Identifier matching ignores separators (only worth it for tokens that look like part numbers).
                if (strlen($compact) >= 4 && preg_match('/\d/', $compact)) {
                    $query->orWhereRaw(self::normalized('products.sku').' LIKE ?', [$compactLike])
                        ->orWhereRaw(self::normalized('products.mpn').' LIKE ?', [$compactLike])
                        ->orWhereIn('products.id', ProductCompatibility::select('product_id')->where(fn (Builder $compat) => $compat
                            ->whereRaw(self::normalized('model_number').' LIKE ?', [$compactLike])
                            ->orWhereRaw(self::normalized('panel_model').' LIKE ?', [$compactLike])
                            ->orWhereRaw(self::normalized('board_number').' LIKE ?', [$compactLike])));
                }
            });
        }
    }

    /**
     * Words of a search, at most six, ignoring one-character noise.
     *
     * @return array<int, string>
     */
    private function tokens(?string $search): array
    {
        if (blank($search)) {
            return [];
        }

        $words = preg_split('/\s+/', mb_strtolower(trim($search))) ?: [];

        return array_slice(array_values(array_unique(array_filter($words, fn (string $word): bool => mb_strlen($word) >= 2))), 0, 6) ?: [trim($search)];
    }

    /**
     * Upper-case letters and digits only.
     */
    public static function compact(string $value): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $value));
    }

    /**
     * SQL that strips dashes, spaces, dots and slashes from a column and upper-cases it.
     */
    private static function normalized(string $column): string
    {
        return "UPPER(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE({$column}, ''), '-', ''), ' ', ''), '.', ''), '/', ''))";
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function applyFilters(Builder $query, ProductFilters $filters): void
    {
        if ($filters->scopeCategoryIds !== []) {
            $query->whereIn('products.category_id', $filters->scopeCategoryIds);
        }

        if ($filters->scopeBrandId !== null) {
            $query->where('products.brand_id', $filters->scopeBrandId);
        }

        if ($filters->categorySlugs !== []) {
            $selectedIds = Category::select('id')->whereIn('slug', $filters->categorySlugs);

            $query->where(function (Builder $query) use ($selectedIds): void {
                $query->whereIn('products.category_id', $selectedIds)
                    ->orWhereIn('products.category_id', Category::select('id')->whereIn('parent_id', $selectedIds));
            });
        }

        if ($filters->brandSlugs !== []) {
            $query->whereIn('products.brand_id', Brand::select('id')->whereIn('slug', $filters->brandSlugs));
        }

        if ($filters->minPrice !== null) {
            $query->whereRaw(self::EFFECTIVE_PRICE.' >= CAST(? AS DECIMAL(14,2))', [$filters->minPrice]);
        }

        if ($filters->maxPrice !== null) {
            $query->whereRaw(self::EFFECTIVE_PRICE.' <= CAST(? AS DECIMAL(14,2))', [$filters->maxPrice]);
        }

        if ($filters->inStockOnly) {
            $query->where(fn (Builder $query) => $query->whereColumn('products.stock_quantity', '>', 'products.reserved_quantity')->orWhere('products.allow_backorders', true));
        }
    }

    /**
     * @param  Builder<Product>  $query
     */
    private function applySort(Builder $query, ProductSort $sort, ?string $search = null): void
    {
        if ($sort === ProductSort::Relevance && filled($search)) {
            // Exact part numbers first, then names starting with / containing the phrase, then newest.
            $compact = self::compact($search);
            $phrase = trim($search);
            $query->orderByRaw(
                'CASE WHEN '.self::normalized('products.sku').' = ? OR '.self::normalized('products.mpn').' = ? THEN 0 WHEN products.name LIKE ? THEN 1 WHEN products.name LIKE ? THEN 2 ELSE 3 END',
                [$compact, $compact, addcslashes($phrase, '%_\\').'%', '%'.addcslashes($phrase, '%_\\').'%'],
            )->latest('products.created_at')->latest('products.id');

            return;
        }

        match ($sort) {
            ProductSort::Relevance,
            ProductSort::Newest => $query->latest('products.created_at')->latest('products.id'),
            ProductSort::PriceLowToHigh => $query->orderByRaw(self::EFFECTIVE_PRICE.' asc')->orderBy('products.id'),
            ProductSort::PriceHighToLow => $query->orderByRaw(self::EFFECTIVE_PRICE.' desc')->orderBy('products.id'),
            ProductSort::NameAToZ => $query->orderBy('products.name'),
        };
    }

    private function likeTerm(string $search): string
    {
        return '%'.addcslashes(trim($search), '%_\\').'%';
    }
}
