<?php

namespace App\Services\Seo;

use App\Models\BlogCategory;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Builds sitemap entries for public, indexable pages only: no account, cart,
 * checkout, search-result, filtered or unpublished URLs.
 */
class SitemapBuilder
{
    public const array SECTIONS = ['pages', 'categories', 'brands', 'products', 'blog', 'compatibility'];

    public function __construct(private CompatibilityPages $compatibility) {}

    /**
     * @return Collection<int, array{loc: string, lastmod: ?string, changefreq: string}>
     */
    public function entries(string $section): Collection
    {
        return match ($section) {
            'pages' => $this->pages(),
            'categories' => Category::query()->active()->get(['slug', 'updated_at'])
                ->map(fn (Category $category): array => $this->entry(route('categories.show', $category), $category->updated_at, 'weekly')),
            'brands' => Brand::query()->active()->get(['slug', 'updated_at'])
                ->map(fn (Brand $brand): array => $this->entry(route('brands.show', $brand), $brand->updated_at, 'weekly')),
            'products' => Product::query()->published()->orderBy('id')->get(['slug', 'updated_at'])
                ->map(fn (Product $product): array => $this->entry(route('products.show', $product), $product->updated_at, 'weekly')),
            'blog' => $this->blog(),
            'compatibility' => collect($this->compatibility->indexableSlugs())
                ->map(fn (string $slug): array => $this->entry(route('compatibility.show', $slug), null, 'weekly')),
            default => collect(),
        };
    }

    /**
     * @return Collection<int, array{loc: string, lastmod: ?string, changefreq: string}>
     */
    private function pages(): Collection
    {
        $live = Page::query()->live()->get(['slug', 'updated_at'])->keyBy('slug');

        $builtIn = collect(Page::BUILT_IN)
            // The warranty page has no built-in text, so it is only listed once published.
            ->reject(fn (array $definition, string $slug): bool => $slug === 'warranty' && ! $live->has($slug))
            ->map(fn (array $definition, string $slug): array => $this->entry(route($definition[0]), $live[$slug]->updated_at ?? null, 'monthly'))
            ->values();

        $custom = $live->reject(fn (Page $page): bool => $page->isBuiltIn())
            ->map(fn (Page $page): array => $this->entry(route('pages.show', $page->slug), $page->updated_at, 'monthly'))
            ->values();

        return collect([
            $this->entry(route('home'), null, 'daily'),
            $this->entry(route('shop'), null, 'daily'),
        ])->merge($builtIn)->merge($custom);
    }

    /**
     * @return Collection<int, array{loc: string, lastmod: ?string, changefreq: string}>
     */
    private function blog(): Collection
    {
        $posts = Post::query()->live()->latest('published_at')->get(['slug', 'updated_at']);

        if ($posts->isEmpty()) {
            return collect();
        }

        $categories = BlogCategory::query()->whereHas('posts', fn ($query) => $query->live())->get(['slug', 'updated_at']);

        return collect([$this->entry(route('blog.index'), $posts->first()->updated_at, 'weekly')])
            ->merge($categories->map(fn (BlogCategory $category): array => $this->entry(route('blog.category', $category), $category->updated_at, 'weekly')))
            ->merge($posts->map(fn (Post $post): array => $this->entry(route('blog.show', $post), $post->updated_at, 'monthly')));
    }

    /**
     * @return array{loc: string, lastmod: ?string, changefreq: string}
     */
    private function entry(string $loc, mixed $lastmod, string $changefreq): array
    {
        return ['loc' => $loc, 'lastmod' => $lastmod?->toAtomString(), 'changefreq' => $changefreq];
    }
}
