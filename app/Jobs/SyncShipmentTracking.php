<?php

namespace App\Jobs;

use App\Models\Shipment;
use App\Services\Shipping\ShipmentTrackingService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Refresh one shipment's tracking from its carrier.
 */
class SyncShipmentTracking implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $uniqueFor = 900;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Shipment $shipment) {}

    public function uniqueId(): string
    {
        return (string) $this->shipment->id;
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(ShipmentTrackingService $tracking): void
    {
        $tracking->sync($this->shipment);
    }
}
