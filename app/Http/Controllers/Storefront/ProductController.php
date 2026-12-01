<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Account\WishlistService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(Request $request, Product $product, WishlistService $wishlists): View
    {
        // Retired products answer 410 Gone so search engines drop them; drafts stay 404.
        if (! Gate::allows('view', $product)) {
            abort($product->status === ProductStatus::Archived ? 410 : 404);
        }

        $product->load(['category.parent', 'brand', 'productType', 'images', 'specifications', 'compatibilities']);

        return view('storefront.products.show', [
            'product' => $product,
            'inWishlist' => $request->user() ? $wishlists->contains($request->user(), $product) : false,
            'relatedProducts' => Product::query()
                ->published()
                ->withCardData()
                ->where('category_id', $product->category_id)
                ->whereKeyNot($product->id)
                ->latest('products.published_at')
                ->limit(4)
                ->get(),
        ]);
    }
}
