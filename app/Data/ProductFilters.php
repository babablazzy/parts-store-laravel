<?php

namespace App\Data;

use App\Enums\ProductSort;

/**
 * Search and filter criteria for product listings. Kept independent of the
 * search engine so a Scout/Meilisearch implementation can consume it later.
 */
final readonly class ProductFilters
{
    /**
     * @param  array<int, string>  $categorySlugs
     * @param  array<int, string>  $brandSlugs
     * @param  array<int, int>  $scopeCategoryIds  Fixed category scope set by a category page.
     */
    public function __construct(
        public ?string $search = null,
        public array $categorySlugs = [],
        public array $brandSlugs = [],
        public ?string $minPrice = null,
        public ?string $maxPrice = null,
        public bool $inStockOnly = false,
        public ProductSort $sort = ProductSort::Newest,
        public array $scopeCategoryIds = [],
        public ?int $scopeBrandId = null,
    ) {}

    /**
     * @param  array<int, int>  $categoryIds
     */
    public function withinCategories(array $categoryIds): self
    {
        return new self(...[...get_object_vars($this), 'scopeCategoryIds' => $categoryIds]);
    }

    public function withinBrand(int $brandId): self
    {
        return new self(...[...get_object_vars($this), 'scopeBrandId' => $brandId]);
    }

    /**
     * Whether the shopper narrowed the listing, used to keep filtered URLs out of search indexes.
     */
    public function isNarrowed(): bool
    {
        return filled($this->search)
            || $this->categorySlugs !== []
            || $this->brandSlugs !== []
            || $this->minPrice !== null
            || $this->maxPrice !== null
            || $this->inStockOnly
            || $this->sort !== ProductSort::Newest;
    }
}
