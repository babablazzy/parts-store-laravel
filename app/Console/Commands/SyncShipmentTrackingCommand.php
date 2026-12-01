<?php

namespace App\Console\Commands;

use App\Enums\ShipmentStatus;
use App\Jobs\SyncShipmentTracking;
use App\Models\Shipment;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('shipments:sync-tracking {--limit=200 : Most shipments to queue in one run}')]
#[Description('Queue tracking refreshes for shipments that are due')]
class SyncShipmentTrackingCommand extends Command
{
    public function handle(): int
    {
        $shipments = Shipment::query()
            ->whereNotNull('waybill_number')
            ->whereNotNull('next_tracking_at')
            ->where('next_tracking_at', '<=', now())
            ->whereNotIn('status', [ShipmentStatus::Delivered, ShipmentStatus::Returned, ShipmentStatus::Cancelled])
            ->orderBy('next_tracking_at')
            ->limit((int) $this->option('limit'))
            ->get();

        $shipments->each(fn (Shipment $shipment) => SyncShipmentTracking::dispatch($shipment));

        $this->components->info("Queued {$shipments->count()} tracking ".str('refresh')->plural($shipments->count()).'.');

        return self::SUCCESS;
    }
}
