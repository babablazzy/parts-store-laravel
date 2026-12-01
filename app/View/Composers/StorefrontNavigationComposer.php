<?php

namespace App\View\Composers;

use App\Models\Category;
use App\Models\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Supplies the category menu to the storefront header and footer.
 */
class StorefrontNavigationComposer
{
    /**
     * @var Collection<int, Category>|null
     */
    private ?Collection $navigationCategories = null;

    public const string CACHE_KEY = 'storefront.navigation';

    public function compose(View $view): void
    {
        $view->with('navigationCategories', $this->navigationCategories());
        $view->with('warrantyPagePublished', $this->warrantyPagePublished());
    }

    /**
     * Cached for an hour; PublicContentCache clears it when pages change.
     */
    private function warrantyPagePublished(): bool
    {
        return Cache::remember(self::CACHE_KEY.'.warranty', now()->addHour(), fn (): bool => Page::query()->live()->where('slug', 'warranty')->exists());
    }

    /**
     * Cached across requests (cleared when categories change) and loaded once
     * per request even though header and footer both need it.
     *
     * @return Collection<int, Category>
     */
    private function navigationCategories(): Collection
    {
        if ($this->navigationCategories !== null) {
            return $this->navigationCategories;
        }

        // Cached as plain arrays: the cache refuses to unserialize objects (cache.serializable_classes).
        $rows = Cache::remember(self::CACHE_KEY, now()->addHour(), fn (): array => Category::query()
            ->active()
            ->topLevel()
            ->with(['children' => fn ($query) => $query->active()->select(['id', 'parent_id', 'name', 'slug'])])
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug'])
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'children' => $category->children->map(fn (Category $child): array => $child->only(['id', 'parent_id', 'name', 'slug']))->all(),
            ])
            ->all());

        return $this->navigationCategories = Category::hydrate(array_map(fn (array $row): array => collect($row)->except('children')->all(), $rows))
            ->each(function (Category $category, int $index) use ($rows): void {
                $category->setRelation('children', Category::hydrate($rows[$index]['children']));
            });
    }
}
