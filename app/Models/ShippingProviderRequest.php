<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Log of one carrier API call with redacted request/response summaries (no credentials, tokens or personal details).
 */
#[Fillable([
    'provider', 'operation', 'shipment_id', 'order_id', 'method', 'endpoint', 'status_code', 'successful',
    'duration_ms', 'provider_request_id', 'request_summary', 'response_summary', 'error',
])]
class ShippingProviderRequest extends Model
{
    public const UPDATED_AT = null;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['successful' => 'boolean', 'request_summary' => 'array', 'response_summary' => 'array'];
    }
}
