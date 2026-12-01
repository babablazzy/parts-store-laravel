<?php

namespace App\Models;

use App\Enums\RecordStatus;
use App\Enums\SpecificationFieldType;
use Database\Factories\ProductTypeSpecificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A specification field definition belonging to a product type,
 * e.g. "Input Voltage" (measurement, VAC) on "TV Power Board".
 */
#[Fillable(['product_type_id', 'name', 'label', 'field_type', 'unit', 'group', 'is_required', 'sort_order', 'status'])]
class ProductTypeSpecification extends Model
{
    /** @use HasFactory<ProductTypeSpecificationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'field_type' => SpecificationFieldType::class,
            'status' => RecordStatus::class,
            'is_required' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ProductType, $this>
     */
    public function productType(): BelongsTo
    {
        return $this->belongsTo(ProductType::class);
    }

    /**
     * @return HasMany<ProductSpecificationOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(ProductSpecificationOption::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Field definition shape consumed by the product form's Alpine component.
     *
     * @return array{id: int, name: string, label: string, type: string, unit: ?string, group: string, required: bool, options: array<int, string>}
     */
    public function toFormDefinition(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'label' => $this->label,
            'type' => $this->field_type->value,
            'unit' => $this->unit,
            'group' => $this->group,
            'required' => $this->is_required,
            'options' => $this->options->pluck('value')->all(),
        ];
    }
}
