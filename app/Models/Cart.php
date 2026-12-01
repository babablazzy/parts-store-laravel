<?php

namespace App\Models;

use App\Enums\CartStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A shopping cart, owned by a customer (user_id) or a guest session token
 * (session_id). Prices are never stored: totals always come from current
 * product prices via CartService::summary().
 */
#[Fillable(['user_id', 'session_id', 'currency', 'status', 'expires_at'])]
class Cart extends Model
{
    protected static function booted(): void
    {
        // active_user_id is unique, so a customer can never have two active carts.
        static::saving(function (Cart $cart): void {
            $cart->active_user_id = $cart->status === CartStatus::Active ? $cart->user_id : null;
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CartStatus::class,
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class)->latest('updated_at')->latest('id');
    }

    public function isActive(): bool
    {
        return $this->status === CartStatus::Active;
    }
}
