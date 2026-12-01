<?php

namespace App\Contracts;

use App\Data\ProductFilters;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Storefront product search. Bound in AppServiceProvider so the MySQL
 * implementation can be swapped for Laravel Scout without touching controllers.
 */
interface ProductSearch
{
    /**
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginate(ProductFilters $filters, int $perPage): LengthAwarePaginator;

    /**
     * @return Collection<int, Product>
     */
    public function suggest(string $term, int $limit = 6): Collection;
}
