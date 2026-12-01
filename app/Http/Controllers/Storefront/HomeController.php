<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $publishedProducts = fn (Builder $query) => $query->published();

        return view('storefront.home', [
            'topCategories' => Category::query()
                ->active()
                ->topLevel()
                ->with(['children' => fn ($query) => $query->active()])
                ->orderBy('sort_order')
                ->get(),
            'popularPartCategories' => Category::query()
                ->active()
                ->whereNotNull('parent_id')
                ->whereHas('products', $publishedProducts)
                ->withCount(['products' => $publishedProducts])
                ->orderByDesc('products_count')
                ->limit(6)
                ->get(),
            'featuredProducts' => Product::query()->published()->featured()->withCardData()->latest('id')->limit(8)->get(),
            'recentProducts' => Product::query()->published()->withCardData()->latest('created_at')->latest('id')->limit(4)->get(),
            'featuredBrands' => Brand::query()->active()->featured()->withCount(['products' => $publishedProducts])->orderBy('name')->get(),
        ]);
    }
}
