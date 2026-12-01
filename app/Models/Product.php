<?php

namespace App\Models;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StockStatus;
use App\Support\Currency;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

#[Fillable([
    'category_id', 'brand_id', 'product_type_id', 'name', 'slug', 'sku', 'mpn',
    'short_description', 'description', 'price', 'cost_price', 'sale_price', 'currency',
    'stock_quantity', 'low_stock_threshold', 'allow_backorders', 'condition', 'warranty_months',
    'warranty_information', 'weight', 'length', 'width', 'height', 'package_type', 'package_quantity', 'is_fragile',
    'handling_notes', 'ships_internationally', 'hs_code', 'country_of_origin',
    'status', 'published_at', 'is_featured', 'seo_title', 'meta_description', 'canonical_url',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Product $product): void {
            if ($product->status === ProductStatus::Active && $product->published_at === null) {
                $product->published_at = now();
            }
        });

        // Keep old product URLs working after a slug change.
        static::updated(function (Product $product): void {
            if (! $product->wasChanged('slug')) {
                return;
            }

            // A slug in use by a live product must never redirect elsewhere.
            SlugRedirect::query()->where('redirectable_type', $product->getMorphClass())->where('old_slug', $product->slug)->delete();
            SlugRedirect::query()->updateOrCreate(
                ['redirectable_type' => $product->getMorphClass(), 'old_slug' => $product->getOriginal('slug')],
                ['redirectable_id' => $product->id],
            );
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'reserved_quantity' => 'integer',
            'low_stock_threshold' => 'integer',
            'allow_backorders' => 'boolean',
            'condition' => ProductCondition::class,
            'warranty_months' => 'integer',
            'status' => ProductStatus::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'weight' => 'decimal:3',
            'length' => 'decimal:2',
            'width' => 'decimal:2',
            'height' => 'decimal:2',
            'package_quantity' => 'integer',
            'is_fragile' => 'boolean',
            'ships_internationally' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return BelongsTo<ProductType, $this>
     */
    public function productType(): BelongsTo
    {
        return $this->belongsTo(ProductType::class);
    }

    /**
     * Specification values (one row per attribute), linked to the type's field definitions.
     *
     * @return HasMany<ProductSpecification, $this>
     */
    public function specifications(): HasMany
    {
        return $this->hasMany(ProductSpecification::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<ProductCompatibility, $this>
     */
    public function compatibilities(): HasMany
    {
        return $this->hasMany(ProductCompatibility::class);
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasOne<ProductImage, $this>
     */
    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->ofMany(['sort_order' => 'min', 'id' => 'min']);
    }

    /**
     * @return HasMany<InventoryMovement, $this>
     */
    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class)->latest('created_at')->latest('id');
    }

    /**
     * @return MorphMany<SlugRedirect, $this>
     */
    public function slugRedirects(): MorphMany
    {
        return $this->morphMany(SlugRedirect::class, 'redirectable');
    }

    /**
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('products.status', ProductStatus::Active);
    }

    /**
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function featured(Builder $query): void
    {
        $query->where('products.is_featured', true);
    }

    /**
     * Eager loads what a product card needs to render without extra queries.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function withCardData(Builder $query): void
    {
        $query->with(['brand:id,name,slug', 'primaryImage']);
    }

    /**
     * Products whose stock is at or below their own (or the store's default) low-stock threshold.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function lowStock(Builder $query): void
    {
        $query->where('products.stock_quantity', '>', 0)
            ->whereRaw('products.stock_quantity <= COALESCE(products.low_stock_threshold, ?)', [(int) config('store.low_stock_threshold')]);
    }

    /**
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function outOfStock(Builder $query): void
    {
        $query->where('products.stock_quantity', '<=', 0);
    }

    public function isPublished(): bool
    {
        return $this->status === ProductStatus::Active;
    }

    /**
     * Units customers can still buy: physical stock minus units held for unpaid orders.
     */
    public function availableQuantity(): int
    {
        return max(0, (int) $this->stock_quantity - (int) $this->reserved_quantity);
    }

    public function stockStatus(): StockStatus
    {
        return StockStatus::fromQuantity($this->availableQuantity(), $this->low_stock_threshold, (bool) $this->allow_backorders);
    }

    public function isOnSale(): bool
    {
        return $this->sale_price !== null && (float) $this->sale_price < (float) $this->price;
    }

    /**
     * The price a customer pays now: the sale price when one applies.
     */
    public function currentPrice(): string
    {
        return $this->isOnSale() ? $this->sale_price : $this->price;
    }

    /**
     * The current price in the visitor's currency (naira for Nigeria, US dollars elsewhere).
     */
    public function formattedPrice(): string
    {
        return app(Currency::class)->display($this->currentPrice());
    }

    public function formattedRegularPrice(): string
    {
        return app(Currency::class)->display($this->price);
    }

    public function formattedSaving(): string
    {
        return app(Currency::class)->display(bcsub((string) $this->price, (string) $this->currentPrice(), 2));
    }

    /**
     * @return Attribute<string, never>
     */
    protected function productTypeLabel(): Attribute
    {
        return Attribute::get(fn (): string => $this->productType?->name ?? 'Electronics part');
    }

    public function seoTitle(): string
    {
        return $this->seo_title ?: $this->name;
    }

    public function seoDescription(): string
    {
        return $this->meta_description
            ?: $this->short_description
            ?: (string) Str::of($this->description ?? '')->squish()->limit(155);
    }

    public function warrantyLabel(): ?string
    {
        if (! $this->warranty_months) {
            return null;
        }

        return $this->warranty_months % 12 === 0
            ? Str::plural('year', $this->warranty_months / 12, true).' warranty'
            : Str::plural('month', $this->warranty_months, true).' warranty';
    }

    /**
     * Specifications grouped for display, keeping each group's first-seen order.
     *
     * @return Collection<string, Collection<int, ProductSpecification>>
     */
    public function groupedSpecifications(): Collection
    {
        return $this->specifications
            ->filter(fn (ProductSpecification $specification): bool => filled($specification->value))
            ->groupBy('group');
    }

    /**
     * Package dimensions as a readable string, or null when none are recorded.
     */
    public function dimensionsLabel(): ?string
    {
        $dimensions = array_filter([$this->length, $this->width, $this->height], fn ($value): bool => $value !== null);

        if (count($dimensions) !== 3) {
            return null;
        }

        return implode(' × ', array_map(fn ($value): string => rtrim(rtrim((string) $value, '0'), '.'), $dimensions)).' cm';
    }
}
