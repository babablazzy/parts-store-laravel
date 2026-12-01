<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One payment attempt for an order. No card details are ever stored.
 */
#[Fillable([
    'order_id', 'gateway', 'reference', 'gateway_transaction_id', 'amount', 'currency', 'status',
    'failure_reason', 'checkout_url', 'payment_type', 'gateway_response', 'verified_at', 'paid_at',
])]
#[Hidden(['gateway_response', 'checkout_url'])]
class Payment extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'gateway_response' => 'array',
            'verified_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return HasMany<PaymentRefund, $this>
     */
    public function refunds(): HasMany
    {
        return $this->hasMany(PaymentRefund::class)->latest('id');
    }

    public function refundedAmount(): string
    {
        return number_format((float) $this->refunds()->where('status', '!=', 'failed')->sum('amount'), 2, '.', '');
    }
}
