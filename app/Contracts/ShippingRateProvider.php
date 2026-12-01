<?php

namespace App\Contracts;

use App\Data\ShippingQuote;
use Illuminate\Support\Collection;

/**
 * Prices shipping for a destination. The manual (zone/rule) implementation can
 * be replaced by a courier API later without touching checkout.
 */
interface ShippingRateProvider
{
    /**
     * @param  string  $subtotal  Merchandise total after discounts, in the base currency.
     * @param  string  $weight  Total weight in kilograms.
     * @return Collection<int, ShippingQuote>
     */
    public function quotes(string $countryCode, ?string $region, string $subtotal, string $weight): Collection;
}
