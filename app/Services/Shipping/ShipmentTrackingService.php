<?php

namespace App\Services\Shipping;

use App\Exceptions\ShippingProviderException;
use App\Models\Shipment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Pulls tracking history from the carrier (GIG has no webhooks). Each
 * shipment is polled at most every few hours, and only until it reaches a
 * final status or is older than the configured limit.
 */
class ShipmentTrackingService
{
    public function __construct(private CarrierRegistry $carriers, private ShipmentService $shipments) {}

    /**
     * @throws ShippingProviderException when $throw is true and the carrier call fails.
     */
    public function sync(Shipment $shipment, bool $throw = false): Shipment
    {
        $carrier = $this->carriers->get($shipment->provider);

        if (! $carrier->supportsTracking() || ! $carrier->isConfigured() || blank($shipment->waybill_number) || $shipment->status->isFinal()) {
            $shipment->update(['next_tracking_at' => null]);

            return $shipment;
        }

        try {
            $updates = $carrier->track($shipment->waybill_number);
        } catch (ShippingProviderException $exception) {
            Log::notice('Tracking sync failed.', ['shipment' => $shipment->reference, 'message' => $exception->getMessage()]);
            $shipment->update(['last_tracked_at' => now(), 'next_tracking_at' => $this->nextCheck($shipment, failed: true)]);

            if ($throw) {
                throw $exception;
            }

            return $shipment;
        }

        $this->shipments->applyTracking($shipment, $updates);
        $shipment->forceFill(['last_tracked_at' => now(), 'next_tracking_at' => $this->nextCheck($shipment)])->save();

        return $shipment;
    }

    private function nextCheck(Shipment $shipment, bool $failed = false): ?Carbon
    {
        if ($shipment->status->isFinal() || $shipment->created_at->lt(now()->subDays((int) config('shipping.tracking.stop_after_days')))) {
            return null;
        }

        $minutes = (int) config('shipping.tracking.interval_minutes');

        return now()->addMinutes($failed ? $minutes * 2 : $minutes);
    }
}
