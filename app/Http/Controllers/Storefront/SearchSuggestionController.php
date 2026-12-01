<?php

namespace App\Http\Controllers\Storefront;

use App\Contracts\ProductSearch;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchSuggestionController extends Controller
{
    public function __invoke(Request $request, ProductSearch $search): JsonResponse
    {
        $validated = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $term = trim($validated['q']);

        $products = $search->suggest($term)->map(fn (Product $product): array => [
            'name' => $product->name,
            'sku' => $product->sku,
            'mpn' => $product->mpn,
            'brand' => $product->brand?->name,
            'price' => $product->formattedPrice(),
            'image' => $product->primaryImage?->src('thumb'),
            'url' => route('products.show', $product),
        ]);

        $categories = Category::query()
            ->active()
            ->where('name', 'like', '%'.addcslashes($term, '%_\\').'%')
            ->orderBy('name')
            ->limit(3)
            ->get(['name', 'slug'])
            ->map(fn (Category $category): array => ['name' => $category->name, 'url' => route('categories.show', $category)]);

        return response()->json([
            'products' => $products->values(),
            'categories' => $categories->values(),
            'all_results_url' => route('shop', ['q' => $term]),
        ]);
    }
}
