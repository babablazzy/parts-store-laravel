<?php

namespace App\Models;

use App\Enums\AddressType;
use Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A saved delivery/billing address. Default flags are only changed through
 * AddressBookService so each customer has at most one default of each kind.
 */
#[Fillable([
    'label', 'recipient_name', 'phone', 'country_code', 'state', 'city',
    'postal_code', 'street_address', 'address_line_2', 'type',
])]
class Address extends Model
{
    /** @use HasFactory<AddressFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AddressType::class,
            'is_default_shipping' => 'boolean',
            'is_default_billing' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function countryName(): string
    {
        return config("countries.list.{$this->country_code}", $this->country_code);
    }

    /**
     * Address formatted as display lines.
     *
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
