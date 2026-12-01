<?php

namespace App\Contracts;

use App\Data\Shipping\CarrierQuote;
use App\Data\Shipping\CarrierShipment;
use App\Data\Shipping\ShipmentRequest;
use App\Data\Shipping\TrackingUpdate;
use App\Exceptions\ShippingProviderException;
use App\Exceptions\ShippingProviderTimeoutException;
use Illuminate\Support\Collection;

/**
 * A delivery carrier (GIG Logistics, or "manual" for parcels booked outside
 * the app). Controllers never call carriers directly: they go through the
 * shipment services, which use this interface.
 */
interface ShippingCarrier
{
    public function key(): string;

    public function name(): string;

    /**
     * Credentials and origin are set, so API calls can be made.
     */
    public function isConfigured(): bool;

    public function supportsLiveQuotes(): bool;

    public function supportsTracking(): bool;

    /**
     * @return Collection<int, CarrierQuote>
     *
     * @throws ShippingProviderException
     */
    public function quote(ShipmentRequest $request): Collection;

    /**
     * @throws ShippingProviderException
     * @throws ShippingProviderTimeoutException when the outcome is unknown (the carrier may have booked it).
     */
    public function createShipment(ShipmentRequest $request, CarrierQuote $quote): CarrierShipment;

    /**
     * Tracking history, oldest first.
     *
     * @return Collection<int, TrackingUpdate>
     *
     * @throws ShippingProviderException
     */
    public function track(string $waybillNumber): Collection;

    /**
     * A public tracking page, only when the carrier provides a real one.
     */
    public function trackingUrl(string $waybillNumber): ?string;
}
