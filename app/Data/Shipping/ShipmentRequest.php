<?php

namespace App\Data\Shipping;

/**
 * Everything a carrier needs to quote or book one parcel shipment. Built by
 * ShipmentRequestBuilder from the order snapshot and admin-confirmed package.
 */
final readonly class ShipmentRequest
{
    /**
     * @param  array{name: ?string, phone: ?string, address: ?string, city: ?string, state: ?string, latitude: ?string, longitude: ?string, gig_station_id: ?string}  $origin
     * @param  array{name: string, phone: string, email: string, address: string, address_line_2: ?string, city: string, state: string, postal_code: ?string, country_code: string, country: string, latitude: ?string, longitude: ?string, gig_station_id: ?string}  $destination
     * @param  array{weight: string, length: string, width: string, height: string, quantity: int, is_fragile: bool, notes: ?string}  $package
     * @param  array<int, array{order_item_id: ?int, description: string, quantity: int, value: string, weight: string, hs_code: ?string, country_of_origin: ?string}>  $items
     */
    public function __construct(
        public array $origin,
        public array $destination,
        public array $package,
        public array $items,
        public string $declaredValue,
        public string $currency,
        public ?int $orderId = null,
    ) {}

    public function isInternational(): bool
    {
        return strtoupper($this->destination['country_code']) !== 'NG';
    }
}
