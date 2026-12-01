<?php

namespace App\Http\Controllers\Storefront;

use App\Contracts\ProductSearch;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductListingRequest;
use App\Services\Catalogue\FilterOptions;
use App\Services\Search\SearchTermRecorder;
use Illuminate\View\View;

use function Illuminate\Support\defer;

class ShopController extends Controller
{
    public function __invoke(ProductListingRequest $request, ProductSearch $search, FilterOptions $filterOptions, SearchTermRecorder $recorder): View
    {
        $filters = $request->filters();
        $products = $search->paginate($filters, config('store.per_page'));

        // Count each search once (first page only), after the response is sent.
        if (filled($filters->search) && $products->currentPage() === 1) {
            $total = $products->total();
            defer(fn () => $recorder->record($filters->search, $total));
        }

        return view('storefront.shop.index', [
            'products' => $products,
            'filters' => $filters,
            'categories' => $filterOptions->categories(),
            'brands' => $filterOptions->brands(),
        ]);
    }
}
