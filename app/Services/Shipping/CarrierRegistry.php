<?php

namespace App\Services\Shipping;

use App\Contracts\ShippingCarrier;
use App\Exceptions\ShippingProviderException;
use App\Services\Shipping\Gig\GigLogisticsCarrier;

/**
 * The carriers staff can ship with.
 */
class CarrierRegistry
{
    public function __construct(private GigLogisticsCarrier $gig, private ManualCarrier $manual) {}

    /**
     * @return array<string, ShippingCarrier>
     */
    public function all(): array
    {
        return [$this->gig->key() => $this->gig, $this->manual->key() => $this->manual];
    }

    /**
     * @throws ShippingProviderException
     */
    public function get(string $key): ShippingCarrier
    {
        return $this->all()[$key] ?? throw new ShippingProviderException("Unknown carrier [{$key}].");
    }
}
