<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\Seo\CompatibilityPages;
use Illuminate\View\View;

/**
 * "Parts for <TV model>" landing pages built from product compatibility data.
 */
class CompatibilityController extends Controller
{
    public function show(string $slug, CompatibilityPages $pages): View
    {
        abort_unless(preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) === 1, 404);

        $rows = $pages->rowsFor($slug);
        abort_if($rows->isEmpty(), 404);

        $first = $rows->first();

        return view('storefront.compatibility.show', [
            'slug' => $slug,
            'model' => $first->modelLabel(),
            'manufacturer' => $first->manufacturer,
            'equipment' => $rows->pluck('equipment_type')->filter()->first(),
            'panels' => $rows->pluck('panel_model')->filter()->unique()->values(),
            'boards' => $rows->pluck('board_number')->filter()->unique()->values(),
            'chassis' => $rows->pluck('chassis_number')->filter()->unique()->values(),
            'products' => $pages->productsFor($slug)->withCardData()->orderBy('products.name')->paginate(config('store.per_page')),
            'indexable' => $pages->isIndexable($slug),
        ]);
    }
}
