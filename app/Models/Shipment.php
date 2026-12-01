<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A parcel sent for an order. Its status is tracked separately from the order's status.
 */
#[Fillable([
    'order_id', 'reference', 'provider', 'provider_shipment_id', 'waybill_number', 'service_name', 'shipping_cost',
    'currency', 'status', 'origin', 'destination', 'package', 'tracking_url', 'estimated_delivery_date', 'last_error',
    'created_by', 'shipped_at', 'delivered_at', 'last_tracked_at', 'next_tracking_at',
])]
class Shipment extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'customer_notified_status' => ShipmentStatus::class,
            'shipping_cost' => 'decimal:2',
            'origin' => 'array',
            'destination' => 'array',
            'package' => 'array',
            'estimated_delivery_date' => 'date',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'last_tracked_at' => 'datetime',
            'next_tracking_at' => 'datetime',
            'customer_notified_status_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<ShipmentItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    /**
     * Newest first.
     *
     * @return HasMany<ShipmentTrackingEvent, $this>
     */
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(ShipmentTrackingEvent::class)->orderByDesc('occurred_at')->orderByDesc('id');
    }

    public function carrierName(): string
    {
        return match ($this->provider) {
            'gig' => 'GIG Logistics',
            default => $this->service_name ?: 'Courier',
        };
    }
}
