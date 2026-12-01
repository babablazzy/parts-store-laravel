<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['shipment_id', 'order_item_id', 'description', 'quantity', 'declared_value', 'hs_code', 'country_of_origin'])]
class ShipmentItem extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['quantity' => 'integer', 'declared_value' => 'decimal:2'];
    }
}
