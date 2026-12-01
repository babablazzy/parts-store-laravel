<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One tracking scan. Kept as history; never overwritten.
 */
#[Fillable(['shipment_id', 'status', 'provider_status', 'description', 'location', 'occurred_at', 'fingerprint'])]
class ShipmentTrackingEvent extends Model
{
    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => ShipmentStatus::class, 'occurred_at' => 'datetime'];
    }
}
