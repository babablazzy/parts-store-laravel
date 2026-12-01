<?php

namespace App\Models;

use Database\Factories\ProductCompatibilityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'product_id', 'manufacturer', 'equipment_type', 'model_number',
    'panel_model', 'chassis_number', 'board_number', 'notes',
])]
class ProductCompatibility extends Model
{
    /** @use HasFactory<ProductCompatibilityFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (ProductCompatibility $compatibility): void {
            $compatibility->model_slug = Str::slug(trim(($compatibility->manufacturer ?? '').' '.$compatibility->model_number));
        });
    }

    /**
     * "LG 43LM6300" style label for headings and links.
     */
    public function modelLabel(): string
    {
        return trim(($this->manufacturer ?? '').' '.$this->model_number);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
