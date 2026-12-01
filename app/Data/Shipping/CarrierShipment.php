<?php

namespace App\Data\Shipping;

/**
 * A shipment as booked with the carrier.
 */
final readonly class CarrierShipment
{
    /**
     * @param  array<string, mixed>  $summary  Non-sensitive response fields kept for reference.
     */
    public function __construct(
        public string $waybillNumber,
        public ?string $providerShipmentId = null,
        public ?string $cost = null,
        public ?string $estimatedDeliveryDate = null,
        public array $summary = [],
    ) {}
}
