<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'type', 'recipient_name', 'phone', 'country_code', 'state', 'city', 'postal_code', 'street_address', 'address_line_2'])]
class OrderAddress extends Model
{
    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function countryName(): string
    {
        return config("countries.list.{$this->country_code}", $this->country_code);
    }

    /**
     * @return array<int, string>
     */
    public function lines(): array
    {
        return array_values(array_filter([
            $this->street_address,
            $this->address_line_2,
            trim("{$this->city}, {$this->state} {$this->postal_code}"),
            $this->countryName(),
        ]));
    }
}
