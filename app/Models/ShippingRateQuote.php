<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A carrier quote requested during fulfilment. is_live is true only for prices returned by the carrier's API.
 */
#[Fillable([
    'order_id', 'provider', 'service_code', 'service_name', 'amount', 'currency', 'is_live',
    'provider_quote_reference', 'request', 'meta', 'requested_by', 'expires_at',
])]
class ShippingRateQuote extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'is_live' => 'boolean', 'request' => 'array', 'meta' => 'array', 'expires_at' => 'datetime'];
    }

    public function isUsable(): bool
    {
        return $this->expires_at === null || $this->expires_at->isFuture();
    }
}
