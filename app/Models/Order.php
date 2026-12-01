<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Support\Money;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A placed order. All amounts, names and addresses are snapshots taken when
 * the order was placed; never recalculate them from live product data.
 */
#[Fillable([
    'number', 'user_id', 'checkout_key', 'customer_name', 'email', 'phone', 'currency', 'base_currency',
    'exchange_rate', 'subtotal', 'discount_total', 'shipping_total', 'tax_total', 'grand_total', 'coupon_id',
    'coupon_code', 'shipping_method_id', 'shipping_method_name', 'shipping_delivery_estimate',
    'shipping_is_estimate', 'total_weight', 'delivery_instructions', 'payment_method', 'placed_at',
    'reservation_expires_at',
])]
#[Hidden(['access_token_hash', 'checkout_key'])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'exchange_rate' => 'decimal:8',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'shipping_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'refunded_total' => 'decimal:2',
            'total_weight' => 'decimal:3',
            'shipping_is_estimate' => 'boolean',
            'stock_deducted' => 'boolean',
            'placed_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'reservation_expires_at' => 'datetime',
            'analytics_purchase_sent_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<OrderAddress, $this>
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(OrderAddress::class);
    }

    /**
     * @return HasOne<OrderAddress, $this>
     */
    public function shippingAddress(): HasOne
    {
        return $this->hasOne(OrderAddress::class)->where('type', 'shipping');
    }

    /**
     * @return HasOne<OrderAddress, $this>
     */
    public function billingAddress(): HasOne
    {
        return $this->hasOne(OrderAddress::class)->where('type', 'billing');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('id');
    }

    /**
     * @return HasOne<Payment, $this>
     */
    public function successfulPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->whereIn('status', [PaymentStatus::Successful, PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded])->latestOfMany();
    }

    /**
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('created_at')->latest('id');
    }

    /**
     * @return HasMany<OrderNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(OrderNote::class)->latest('created_at')->latest('id');
    }

    /**
     * Newest first.
     *
     * @return HasMany<Shipment, $this>
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class)->latest('id');
    }

    /**
     * @return BelongsTo<Coupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function money(string|int|float|null $amount): string
    {
        return Money::format($amount, $this->currency);
    }

    public function isAwaitingPayment(): bool
    {
        return $this->status === OrderStatus::PendingPayment && ! $this->payment_status->isPaid();
    }

    /**
     * Whether the customer can still pay (or retry paying) for this order.
     */
    public function canBePaid(): bool
    {
        return $this->isAwaitingPayment() && ($this->reservation_expires_at === null || $this->reservation_expires_at->isFuture());
    }

    /**
     * The secret in a guest's order link. It is derived from a random per-order
     * secret (access_token_hash) and the app key, so neither a database leak
     * nor the order number alone is enough to build it. Rotating the secret
     * revokes every link sent so far.
     */
    public function accessToken(): string
    {
        return hash_hmac('sha256', $this->number.'|'.$this->access_token_hash, (string) config('app.key'));
    }

    public function matchesAccessToken(?string $token): bool
    {
        return is_string($token) && $token !== '' && hash_equals($this->accessToken(), $token);
    }

    public function rotateAccessToken(): void
    {
        $this->forceFill(['access_token_hash' => bin2hex(random_bytes(32))])->save();
    }

    /**
     * Where the customer views this order: their account for customers, the secure link for guests.
     */
    public function customerUrl(): string
    {
        return $this->user_id !== null
            ? route('account.orders.show', $this)
            : route('orders.track', ['order' => $this, 'token' => $this->accessToken()]);
    }

    public function isGuest(): bool
    {
        return $this->user_id === null;
    }
}
