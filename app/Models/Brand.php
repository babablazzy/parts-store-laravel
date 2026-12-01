<?php

namespace App\Models;

use App\Enums\RecordStatus;
use Database\Factories\BrandFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'logo', 'seo_title', 'meta_description', 'status', 'is_featured'])]
class Brand extends Model
{
    /** @use HasFactory<BrandFactory> */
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
            'is_featured' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @param  Builder<Brand>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', RecordStatus::Active);
    }

    /**
     * @param  Builder<Brand>  $query
     */
    #[Scope]
    protected function featured(Builder $query): void
    {
        $query->where('is_featured', true);
    }

    public function isActive(): bool
    {
        return $this->status === RecordStatus::Active;
    }

    public function logoUrl(): ?string
    {
        return $this->logo ? (str_starts_with($this->logo, 'http') ? $this->logo : asset($this->logo)) : null;
    }

    public function seoTitle(): string
    {
        return $this->seo_title ?: "{$this->name} spare parts";
    }

    public function seoDescription(): string
    {
        return $this->meta_description ?: ($this->description ?? "Shop {$this->name} electronics spare parts.");
    }

    public function initials(): string
    {
        return mb_strtoupper(mb_substr($this->name, 0, 2));
    }
}
