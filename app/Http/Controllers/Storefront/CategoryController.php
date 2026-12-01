<?php

namespace App\Http\Controllers\Storefront;

use App\Contracts\ProductSearch;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductListingRequest;
use App\Models\Category;
use App\Services\Catalogue\FilterOptions;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function show(Category $category, ProductListingRequest $request, ProductSearch $search, FilterOptions $filterOptions): View
    {
        abort_unless($category->isActive(), 404);

        $category->load(['parent', 'children' => fn ($query) => $query->active()]);
        $filters = $request->filters()->withinCategories($category->selfAndChildIds());

        return view('storefront.categories.show', [
            'category' => $category,
            'products' => $search->paginate($filters, config('store.per_page')),
            'filters' => $filters,
            'brands' => $filterOptions->brands(),
        ]);
    }
}
