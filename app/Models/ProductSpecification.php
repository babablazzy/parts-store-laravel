<?php

namespace App\Models;

use Database\Factories\ProductSpecificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A product's value for one specification. Label, group and unit are stored
 * with the value so the storefront keeps rendering correctly even if the
 * field definition is later renamed or deactivated.
 */
#[Fillable(['product_id', 'product_type_specification_id', 'group', 'key', 'label', 'value', 'unit', 'sort_order'])]
class ProductSpecification extends Model
{
    /** @use HasFactory<ProductSpecificationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<ProductTypeSpecification, $this>
     */
    public function field(): BelongsTo
    {
        return $this->belongsTo(ProductTypeSpecification::class, 'product_type_specification_id');
    }

    /**
     * The value with its unit appended, e.g. "12 V" or "55 in".
     */
    public function displayValue(): string
    {
        return $this->unit ? "{$this->value} {$this->unit}" : (string) $this->value;
    }
}
