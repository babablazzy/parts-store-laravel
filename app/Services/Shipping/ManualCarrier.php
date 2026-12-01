<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingCarrier;
use App\Data\Shipping\CarrierQuote;
use App\Data\Shipping\CarrierShipment;
use App\Data\Shipping\ShipmentRequest;
use App\Exceptions\ShippingProviderException;
use Illuminate\Support\Collection;

/**
 * Parcels booked outside the app (another courier, store dispatch rider, or
 * GIG's own dashboard). Staff enter the waybill and update the status by hand.
 */
class ManualCarrier implements ShippingCarrier
{
    public const string KEY = 'manual';

    public function key(): string
    {
        return self::KEY;
    }

    public function name(): string
    {
        return 'Other courier (manual)';
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function supportsLiveQuotes(): bool
    {
        return false;
    }

    public function supportsTracking(): bool
    {
        return false;
    }

    public function quote(ShipmentRequest $request): Collection
    {
        return collect();
    }

    public function createShipment(ShipmentRequest $request, CarrierQuote $quote): CarrierShipment
    {
        $waybill = $quote->meta['waybill_number'] ?? null;

        if (blank($waybill)) {
            throw new ShippingProviderException('Enter the waybill or tracking number from the courier.');
        }

        return new CarrierShipment(waybillNumber: (string) $waybill, cost: $quote->amount);
    }

    public function track(string $waybillNumber): Collection
    {
        return collect();
    }

    public function trackingUrl(string $waybillNumber): ?string
    {
        return null;
    }
}
