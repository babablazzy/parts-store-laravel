<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingRateProvider;
use App\Data\ShippingQuote;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Models\ShippingZoneRule;
use Illuminate\Support\Collection;

/**
 * Prices shipping from admin-configured zones. The most specific matching zone
 * wins (region beats country beats "all other countries"), and each of its
 * active methods is priced as base rate + rate per kg, or free above the
 * method's threshold. Amounts are estimates until confirmed by the store.
 */
class ManualShippingCalculator implements ShippingRateProvider
{
    public function quotes(string $countryCode, ?string $region, string $subtotal, string $weight): Collection
    {
        $zone = $this->zoneFor(strtoupper($countryCode), $region);

        if ($zone === null) {
            return collect();
        }

        return $zone->methods
            ->where('is_active', true)
            ->values()
            ->map(fn (ShippingMethod $method): ShippingQuote => $this->quote($method, $subtotal, $weight));
    }

    public function zoneFor(string $countryCode, ?string $region): ?ShippingZone
    {
        $zones = ShippingZone::query()
            ->where('is_active', true)
            ->with(['rules', 'methods'])
            ->orderBy('sort_order')
            ->get();

        $best = null;
        $bestSpecificity = -1;

        foreach ($zones as $zone) {
            $specificity = $zone->rules
                ->filter(fn (ShippingZoneRule $rule): bool => $rule->matches($countryCode, $region))
                ->max(fn (ShippingZoneRule $rule): int => $rule->specificity());

            if ($specificity !== null && $specificity > $bestSpecificity) {
                $best = $zone;
                $bestSpecificity = $specificity;
            }
        }

        return $best;
    }

    private function quote(ShippingMethod $method, string $subtotal, string $weight): ShippingQuote
    {
        $threshold = $method->free_shipping_threshold;

        if ($threshold !== null && bccomp($subtotal, (string) $threshold, 2) >= 0) {
            return new ShippingQuote($method, '0.00', isFree: true);
        }

        $amount = bcadd((string) $method->base_rate, bcmul((string) $method->per_kg_rate, $weight, 4), 2);

        return new ShippingQuote($method, $amount, isFree: bccomp($amount, '0', 2) === 0);
    }
}
