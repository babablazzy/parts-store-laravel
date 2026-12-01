<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * country_code NULL = any country; region NULL = the whole country.
 */
#[Fillable(['shipping_zone_id', 'country_code', 'region'])]
class ShippingZoneRule extends Model
{
    /**
     * @return BelongsTo<ShippingZone, $this>
     */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class, 'shipping_zone_id');
    }

    /**
     * How specific the rule is: region match beats country match beats "anywhere".
     */
    public function specificity(): int
    {
        return match (true) {
            $this->country_code === null => 0,
            $this->region === null => 1,
            default => 2,
        };
    }

    public function matches(string $countryCode, ?string $region): bool
    {
        if ($this->country_code === null) {
            return true;
        }

        if ($this->country_code !== $countryCode) {
            return false;
        }

        return $this->region === null || mb_strtolower(trim($this->region)) === mb_strtolower(trim((string) $region));
    }

    public function label(): string
    {
        if ($this->country_code === null) {
            return 'All other countries';
        }

        $country = config("countries.list.{$this->country_code}", $this->country_code);

        return $this->region ? "{$this->region}, {$country}" : $country;
    }
}
