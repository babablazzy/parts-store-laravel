<?php

namespace App\Services\Seo;

use App\Models\BlogCategory;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCompatibility;
use App\View\Composers\StorefrontNavigationComposer;
use Illuminate\Support\Facades\Cache;

/**
 * Cache for public, non-personal content (navigation, sitemaps, compatibility
 * page list). Any change to catalogue or CMS content bumps a version number,
 * which invalidates every versioned key at once. Prices and stock are never
 * served from this cache.
 */
class PublicContentCache
{
    private const string VERSION_KEY = 'public-content.version';

    /**
     * Models whose changes invalidate public content.
     *
     * @var array<int, class-string>
     */
    public const array WATCHED = [Category::class, Brand::class, Product::class, ProductCompatibility::class, Page::class, Post::class, BlogCategory::class];

    public static function version(): int
    {
        return (int) Cache::rememberForever(self::VERSION_KEY, fn (): int => 1);
    }

    public static function key(string $name): string
    {
        return 'public-content.v'.self::version().".{$name}";
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
        Cache::forget(StorefrontNavigationComposer::CACHE_KEY);
        Cache::forget(StorefrontNavigationComposer::CACHE_KEY.'.warranty');
        Cache::forget(CompatibilityPages::CACHE_KEY);
    }

    /**
     * Clear the cache whenever a watched model is saved or deleted.
     */
    public static function watch(): void
    {
        foreach (self::WATCHED as $model) {
            $model::saved(fn () => self::flush());
            $model::deleted(fn () => self::flush());
        }
    }
}
