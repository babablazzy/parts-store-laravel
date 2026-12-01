<?php

namespace App\Models;

use App\Enums\RecordStatus;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['parent_id', 'name', 'slug', 'description', 'image', 'seo_title', 'meta_description', 'status', 'sort_order'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RecordStatus::class,
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * @return HasMany<Category, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order');
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @param  Builder<Category>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', RecordStatus::Active);
    }

    /**
     * @param  Builder<Category>  $query
     */
    #[Scope]
    protected function topLevel(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    /**
     * Icon shown when the category has no image uploaded.
     */
    public function iconName(): string
    {
        return match (true) {
            str_contains($this->slug, 'screen'), str_contains($this->slug, 'tv') => 'tv',
            str_contains($this->slug, 'backlight'), str_contains($this->slug, 'led') => 'light-bulb',
            str_contains($this->slug, 'power') => 'bolt',
            str_contains($this->slug, 'mainboard'), str_contains($this->slug, 'integrated'), str_contains($this->slug, 'component') => 'cpu',
            default => 'cube',
        };
    }

    public function isActive(): bool
    {
        return $this->status === RecordStatus::Active;
    }

    /**
     * IDs of this category and its direct sub-categories, used to list products.
     *
     * @return array<int, int>
     */
    public function selfAndChildIds(): array
    {
        return [$this->id, ...$this->children()->pluck('id')->all()];
    }

    /**
     * IDs of every category below this one, at any depth. Used to stop a
     * category being moved underneath itself.
     *
     * @return array<int, int>
     */
    public function descendantIds(): array
    {
        $descendants = [];
        $frontier = [$this->id];

        while ($frontier !== []) {
            $frontier = Category::query()->whereIn('parent_id', $frontier)->whereNotIn('id', $descendants)->pluck('id')->all();
            $descendants = [...$descendants, ...$frontier];
        }

        return $descendants;
    }

    public function imageUrl(): ?string
    {
        return $this->image ? (str_starts_with($this->image, 'http') ? $this->image : asset($this->image)) : null;
    }

    public function seoTitle(): string
    {
        return $this->seo_title ?: $this->name;
    }

    public function seoDescription(): string
    {
        return $this->meta_description ?: ($this->description ?? "Shop {$this->name} spare parts by brand, price and availability.");
    }
}
