<?php

namespace App\Data\Shipping;

use App\Enums\ShipmentStatus;
use Carbon\CarbonImmutable;

/**
 * One tracking scan from a carrier. $status is null when the carrier's wording
 * could not be mapped reliably; the event is still recorded for staff to read.
 */
final readonly class TrackingUpdate
{
    public function __construct(
        public ?ShipmentStatus $status,
        public string $providerStatus,
        public ?string $description = null,
        public ?string $location = null,
        public ?CarbonImmutable $occurredAt = null,
    ) {}

    public function fingerprint(): string
    {
        return hash('sha256', implode('|', [$this->providerStatus, $this->description, $this->location, $this->occurredAt?->toIso8601String()]));
    }
}
