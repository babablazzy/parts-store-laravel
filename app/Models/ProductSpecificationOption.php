<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_type_specification_id', 'value', 'sort_order'])]
class ProductSpecificationOption extends Model
{
    /**
     * @return BelongsTo<ProductTypeSpecification, $this>
     */
    public function field(): BelongsTo
    {
        return $this->belongsTo(ProductTypeSpecification::class, 'product_type_specification_id');
    }
}
