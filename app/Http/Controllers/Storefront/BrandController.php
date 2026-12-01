<?php

namespace App\Http\Controllers\Storefront;

use App\Contracts\ProductSearch;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductListingRequest;
use App\Models\Brand;
use App\Services\Catalogue\FilterOptions;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function show(Brand $brand, ProductListingRequest $request, ProductSearch $search, FilterOptions $filterOptions): View
    {
        abort_unless($brand->isActive(), 404);

        $filters = $request->filters()->withinBrand($brand->id);

        return view('storefront.brands.show', [
            'brand' => $brand,
            'products' => $search->paginate($filters, config('store.per_page')),
            'filters' => $filters,
            'categories' => $filterOptions->categories(),
        ]);
    }
}
