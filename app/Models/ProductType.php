<?php

namespace App\Models;

use App\Enums\RecordStatus;
use Database\Factories\ProductTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'status', 'sort_order'])]
class ProductType extends Model
{
    /** @use HasFactory<ProductTypeFactory> */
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

    /**
     * All field definitions, including inactive ones.
     *
     * @return HasMany<ProductTypeSpecification, $this>
     */
    public function specificationFields(): HasMany
    {
        return $this->hasMany(ProductTypeSpecification::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<ProductTypeSpecification, $this>
     */
    public function activeSpecificationFields(): HasMany
    {
        return $this->specificationFields()->where('status', RecordStatus::Active);
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @param  Builder<ProductType>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', RecordStatus::Active);
    }
}
