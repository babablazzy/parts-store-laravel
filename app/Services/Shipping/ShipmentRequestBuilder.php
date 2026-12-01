<?php

namespace App\Services\Shipping;

use App\Data\Shipping\ShipmentRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\Currency;

/**
 * Builds a carrier request from an order's snapshot, the store's dispatch
 * origin and the package details confirmed by staff.
 */
class ShipmentRequestBuilder
{
    /**
     * Suggested package from product data, falling back to the default package.
     * Values may be null: staff must complete them before booking.
     *
     * @return array{weight: ?string, length: ?string, width: ?string, height: ?string, quantity: int, is_fragile: bool, notes: ?string}
     */
    public function suggestedPackage(Order $order): array
    {
        $order->loadMissing('items.product');
        $default = config('shipping.default_package');
        $weight = 0.0;
        $missingWeight = false;
        $length = $width = $height = 0.0;
        $fragile = false;
        $notes = [];

        foreach ($order->items as $item) {
            $product = $item->product;
            $unitWeight = $item->unit_weight ?? $product?->weight;
            $missingWeight = $missingWeight || $unitWeight === null;
            $weight += (float) $unitWeight * $item->quantity;
            $length = max($length, (float) $product?->length);
            $width = max($width, (float) $product?->width);
            $height += (float) $product?->height * $item->quantity;
            $fragile = $fragile || (bool) $product?->is_fragile;

            if ($product?->handling_notes) {
                $notes[] = $product->handling_notes;
            }
        }

        $format = fn (float $value): ?string => $value > 0 ? rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.') : null;

        return [
            'weight' => $missingWeight ? ($default['weight'] ?? null) : $format($weight),
            'length' => $format($length) ?? ($default['length'] ?? null),
            'width' => $format($width) ?? ($default['width'] ?? null),
            'height' => $format($height) ?? ($default['height'] ?? null),
            'quantity' => 1,
            'is_fragile' => $fragile,
            'notes' => $notes ? implode('; ', array_unique($notes)) : null,
        ];
    }

    /**
     * @param  array{weight: string, length: string, width: string, height: string, quantity?: int, is_fragile?: bool, notes?: ?string}  $package
     * @param  array{latitude?: ?string, longitude?: ?string, gig_station_id?: ?string}  $destinationExtras
     */
    public function build(Order $order, array $package, array $destinationExtras = []): ShipmentRequest
    {
        $order->loadMissing(['items.product', 'shippingAddress']);
        $address = $order->shippingAddress;
        $baseRate = Currency::rate($order->currency);

        $items = $order->items->map(fn (OrderItem $item): array => [
            'order_item_id' => $item->id,
            'description' => $item->product_name,
            'quantity' => $item->quantity,
            // Declared values are sent to the carrier in naira.
            'value' => number_format((float) $item->line_total * (float) $baseRate, 2, '.', ''),
            'weight' => (string) ($item->unit_weight ?? $item->product?->weight ?? '0'),
            'hs_code' => $item->product?->hs_code,
            'country_of_origin' => $item->product?->country_of_origin,
        ])->all();

        return new ShipmentRequest(
            origin: [
                'name' => config('shipping.origin.name') ?: config('store.name'),
                'phone' => config('shipping.origin.phone') ?: config('store.contact.phone'),
                'address' => config('shipping.origin.address'),
                'city' => config('shipping.origin.city'),
                'state' => config('shipping.origin.state'),
                'latitude' => config('shipping.origin.latitude'),
                'longitude' => config('shipping.origin.longitude'),
                'gig_station_id' => config('shipping.origin.gig_station_id'),
            ],
            destination: [
                'name' => $address->recipient_name,
                'phone' => $address->phone,
                'email' => $order->email,
                'address' => $address->street_address,
                'address_line_2' => $address->address_line_2,
                'city' => $address->city,
                'state' => $address->state,
                'postal_code' => $address->postal_code,
                'country_code' => strtoupper($address->country_code),
                'country' => $address->countryName(),
                'latitude' => $destinationExtras['latitude'] ?? null,
                'longitude' => $destinationExtras['longitude'] ?? null,
                'gig_station_id' => $destinationExtras['gig_station_id'] ?? null,
            ],
            package: [
                'weight' => (string) $package['weight'],
                'length' => (string) $package['length'],
                'width' => (string) $package['width'],
                'height' => (string) $package['height'],
                'quantity' => (int) ($package['quantity'] ?? 1),
                'is_fragile' => (bool) ($package['is_fragile'] ?? false),
                'notes' => $package['notes'] ?? null,
            ],
            items: $items,
            declaredValue: collect($items)->reduce(fn (string $sum, array $item): string => bcadd($sum, $item['value'], 2), '0.00'),
            currency: Currency::base(),
            orderId: $order->id,
        );
    }
}
