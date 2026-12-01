<?php

namespace App\Services\Catalogue;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Options shown in the listing filter sidebar.
 */
class FilterOptions
{
    /**
     * Top-level categories with their active sub-categories.
     *
     * @return Collection<int, Category>
     */
    public function categories(): Collection
    {
        return Category::query()
            ->active()
            ->topLevel()
            ->with(['children' => fn ($query) => $query->active()])
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug']);
    }

    /**
     * Active brands that have at least one published product.
     *
     * @return Collection<int, Brand>
     */
    public function brands(): Collection
    {
        return Brand::query()
            ->active()
            ->whereHas('products', fn (Builder $query) => $query->published())
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);
    }
}
