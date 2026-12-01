<?php

namespace App\Data\Shipping;

/**
 * One delivery option returned by a carrier, normalised.
 */
final readonly class CarrierQuote
{
    /**
     * @param  array<string, mixed>  $meta  Provider details needed to book this option (never secrets).
     */
    public function __construct(
        public string $serviceCode,
        public string $serviceName,
        public string $amount,
        public string $currency,
        public bool $isLive,
        public ?string $reference = null,
        public ?string $estimatedDelivery = null,
        public array $meta = [],
    ) {}
}
