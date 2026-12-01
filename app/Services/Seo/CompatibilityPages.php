<?php

namespace App\Services\Seo;

use App\Models\Product;
use App\Models\ProductCompatibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Landing pages for TV models ("Parts for LG 43LM6300"). A page is only
 * indexed (and listed in the sitemap) when enough published products fit
 * that model, so the site does not grow thousands of thin pages.
 */
class CompatibilityPages
{
    public const string CACHE_KEY = 'seo.compatibility-slugs';

    public static function minimumProducts(): int
    {
        return max(1, (int) config('seo.compatibility_min_products', 2));
    }

    /**
     * Published products that fit a model slug.
     *
     * @return Builder<Product>
     */
    public function productsFor(string $slug): Builder
    {
        return Product::query()
            ->published()
            ->whereIn('products.id', ProductCompatibility::select('product_id')->where('model_slug', $slug));
    }

    public function isIndexable(string $slug): bool
    {
        return in_array($slug, $this->indexableSlugs(), true);
    }

    /**
     * Model slugs with enough published products to deserve an indexed page (cached for an hour).
     *
     * @return array<int, string>
     */
    public function indexableSlugs(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addHour(), fn (): array => ProductCompatibility::query()
            ->whereNotNull('model_slug')
            ->whereIn('product_id', Product::query()->published()->select('id'))
            ->groupBy('model_slug')
            ->havingRaw('COUNT(DISTINCT product_id) >= ?', [self::minimumProducts()])
            ->orderBy('model_slug')
            ->pluck('model_slug')
            ->all());
    }

    /**
     * Rows describing the model on a page: brand, model number, panel and board numbers.
     *
     * @return Collection<int, ProductCompatibility>
     */
    public function rowsFor(string $slug): Collection
    {
        return ProductCompatibility::query()
            ->where('model_slug', $slug)
            ->whereIn('product_id', Product::query()->published()->select('id'))
            ->get();
    }
}
