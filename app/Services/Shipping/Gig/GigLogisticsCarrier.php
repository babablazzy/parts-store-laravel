<?php

namespace App\Services\Shipping\Gig;

use App\Contracts\ShippingCarrier;
use App\Data\Shipping\CarrierQuote;
use App\Data\Shipping\CarrierShipment;
use App\Data\Shipping\ShipmentRequest;
use App\Data\Shipping\TrackingUpdate;
use App\Enums\ShipmentStatus;
use App\Exceptions\ShippingProviderException;
use App\Exceptions\ShippingProviderTimeoutException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * GIG Logistics carrier built on the documented third-party API:
 *  - POST /price/v3 and POST /intlShipment/price for quotes,
 *  - POST /capture/preshipment and POST /intlShipment/create for bookings,
 *  - GET /track/mobileShipment?Waybill= for tracking,
 *  - GET /localstations/get for station ids.
 *
 * The published schema documents request fields but leaves response "data"
 * untyped, so responses are read defensively and anything unrecognised fails
 * loudly instead of being guessed. GIG has no webhooks: tracking is polled.
 */
class GigLogisticsCarrier implements ShippingCarrier
{
    public function __construct(private GigClient $client) {}

    public function key(): string
    {
        return GigClient::PROVIDER;
    }

    public function name(): string
    {
        return 'GIG Logistics';
    }

    public function isConfigured(): bool
    {
        return $this->client->isConfigured();
    }

    public function supportsLiveQuotes(): bool
    {
        return true;
    }

    public function supportsTracking(): bool
    {
        return true;
    }

    public function quote(ShipmentRequest $request): Collection
    {
        if ($request->isInternational()) {
            return $this->internationalQuote($request);
        }

        $this->assertDomesticReady($request);

        $data = $this->client->post('quote', '/price/v3', [
            'SenderStationId' => (int) $request->origin['gig_station_id'],
            'ReceiverStationId' => (int) $request->destination['gig_station_id'],
            'SenderAddress' => (string) $request->origin['address'],
            'ReceiverAddress' => $this->fullAddress($request),
            'VehicleType' => (int) config('services.gig.vehicle_type', 2),
            'IsPriorityShipment' => false,
            'SenderLocation' => $this->location($request->origin),
            'ReceiverLocation' => $this->location($request->destination),
            'PickUpOptions' => (int) config('services.gig.pickup_option', 1),
            'ShipmentItems' => $this->domesticItems($request),
        ], ['order_id' => $request->orderId], retry: true);

        $amount = $this->findAmount(is_array($data) ? $data : []);

        if ($amount === null) {
            throw new ShippingProviderException('GIG Logistics returned a price response in an unexpected format. See the API log for details.');
        }

        return collect([new CarrierQuote(
            serviceCode: 'gig-domestic',
            serviceName: 'GIG Logistics door delivery',
            amount: $amount,
            currency: 'NGN',
            isLive: true,
            meta: ['receiver_station_id' => $request->destination['gig_station_id']],
        )]);
    }

    public function createShipment(ShipmentRequest $request, CarrierQuote $quote): CarrierShipment
    {
        return $request->isInternational() ? $this->createInternational($request) : $this->createDomestic($request);
    }

    public function track(string $waybillNumber): Collection
    {
        $data = $this->client->get('track', '/track/mobileShipment', ['Waybill' => $waybillNumber, 'fetchOption' => 1]);

        return collect($this->trackingEntries($data))
            ->map(fn (array $entry): ?TrackingUpdate => $this->toTrackingUpdate($entry))
            ->filter()
            ->sortBy(fn (TrackingUpdate $update): int => $update->occurredAt?->getTimestamp() ?? 0)
            ->values();
    }

    public function trackingUrl(string $waybillNumber): ?string
    {
        $template = config('services.gig.tracking_url');

        return filled($template) && str_contains($template, '{waybill}')
            ? str_replace('{waybill}', rawurlencode($waybillNumber), $template)
            : null;
    }

    /**
     * Local stations for the admin's origin/destination pickers (cached for a day).
     *
     * @return array<int|string, string> station id => name
     */
    public function localStations(): array
    {
        return Cache::remember('gig.local-stations', now()->addDay(), function (): array {
            $data = $this->client->get('stations', '/localstations/get');

            return collect(is_array($data) ? (array_is_list($data) ? $data : (Arr::first(array_filter($data, 'is_array')) ?? [])) : [])
                ->filter(fn (mixed $station): bool => is_array($station))
                ->mapWithKeys(function (array $station): array {
                    $id = $station['StationId'] ?? $station['stationId'] ?? $station['Id'] ?? $station['id'] ?? null;
                    $name = $station['StationName'] ?? $station['stationName'] ?? $station['Name'] ?? $station['name'] ?? null;
                    $state = $station['StateName'] ?? $station['stateName'] ?? null;

                    return $id === null || $name === null ? [] : [$id => trim($name.($state ? " ({$state})" : ''))];
                })
                ->sort()
                ->all();
        });
    }

    private function createDomestic(ShipmentRequest $request): CarrierShipment
    {
        $this->assertDomesticReady($request);
        $origin = $request->origin;
        $destination = $request->destination;

        $data = $this->client->post('create_shipment', '/capture/preshipment', [
            'SenderDetails' => [
                'SenderName' => (string) $origin['name'],
                'SenderPhoneNumber' => (string) $origin['phone'],
                'SenderStationId' => (int) $origin['gig_station_id'],
                'SenderAddress' => (string) $origin['address'],
                'InputtedSenderAddress' => (string) $origin['address'],
                'SenderLocality' => (string) ($origin['city'] ?: $origin['state']),
                'SenderLocation' => $this->location($origin),
            ],
            'ReceiverDetails' => [
                'ReceiverStationId' => (int) $destination['gig_station_id'],
                'ReceiverName' => $destination['name'],
                'ReceiverPhoneNumber' => $destination['phone'],
                'ReceiverAddress' => $this->fullAddress($request),
                'InputtedReceiverAddress' => $this->fullAddress($request),
                'ReceiverLocation' => $this->location($destination),
            ],
            'ShipmentDetails' => [
                'VehicleType' => (int) config('services.gig.vehicle_type', 2),
                'IsBatchPickUp' => 0,
                'IsFromAgility' => 0,
                'PickUpOptions' => (int) config('services.gig.pickup_option', 1),
            ],
            'ShipmentItems' => $this->domesticItems($request),
        ], ['order_id' => $request->orderId]);

        return $this->toCarrierShipment(is_array($data) ? $data : []);
    }

    private function createInternational(ShipmentRequest $request): CarrierShipment
    {
        $logisticsCompany = config('services.gig.intl_logistics_company');
        $deliveryType = config('services.gig.intl_delivery_type');

        if (blank($logisticsCompany) || blank($deliveryType)) {
            throw new ShippingProviderException('International GIG bookings need the LogisticsCompany and DeliveryType values that GIG assigns to your account. Add them in Admin → Settings once GIG confirms them.');
        }

        $destination = $request->destination;

        $data = $this->client->post('create_international_shipment', '/intlShipment/create', [
            'Shipments' => [[
                'Receiver' => [
                    'ReceiverName' => $destination['name'],
                    'ReceiverPhoneNumber' => $destination['phone'],
                    'ReceiverAltPhoneNumber' => $destination['phone'],
                    'ReceiverEmail' => $destination['email'],
                    'ReceiverCity' => $destination['city'],
                    'ReceiverAddress' => trim($destination['address'].' '.($destination['address_line_2'] ?? '')),
                    'ReceiverState' => $destination['state'],
                    'ReceiverPostalCode' => (string) $destination['postal_code'],
                    'ReceiverCountryCode' => $destination['country_code'],
                    'ReceiverCountry' => $destination['country'],
                    'ReceiverStateOrProvinceCode' => $destination['state'],
                ],
                'ShipmentItems' => $this->internationalItems($request),
                'ShipmentDetails' => [
                    'Description' => mb_substr(collect($request->items)->pluck('description')->implode(', '), 0, 250),
                    'ManufacturerCountry' => $this->manufacturerCountry($request),
                    'PickupOptions' => (int) config('services.gig.pickup_option', 1),
                    'DeclaredValue' => (float) $request->declaredValue,
                    'DeliveryType' => (int) $deliveryType,
                    'LogisticsCompany' => (int) $logisticsCompany,
                ],
                'ShipmentPackages' => [$this->packageDimensions($request)],
            ]],
        ], ['order_id' => $request->orderId]);

        $data = is_array($data) && array_is_list($data) ? ($data[0] ?? []) : $data;

        return $this->toCarrierShipment(is_array($data) ? $data : []);
    }

    /**
     * @return Collection<int, CarrierQuote>
     */
    private function internationalQuote(ShipmentRequest $request): Collection
    {
        $this->assertPackageComplete($request);
        $destination = $request->destination;

        $data = $this->client->post('quote_international', '/intlShipment/price', [
            'ReceiverCity' => $destination['city'],
            'ReceiverAddress' => trim($destination['address'].' '.($destination['address_line_2'] ?? '')),
            'ReceiverPostalCode' => (string) $destination['postal_code'],
            'ReceiverCountryCode' => $destination['country_code'],
            'ReceiverCountry' => $destination['country'],
            'ReceiverStateOrProvinceCode' => $destination['state'],
            'PickupOptions' => (int) config('services.gig.pickup_option', 1),
            'DeclaredValue' => (float) $request->declaredValue,
            'ShipmentItems' => $this->internationalItems($request),
            'ShipmentPackages' => [$this->packageDimensions($request)],
        ], ['order_id' => $request->orderId], retry: true);

        $options = is_array($data) && array_is_list($data) ? $data : [is_array($data) ? $data : []];

        $quotes = collect($options)
            ->filter(fn (mixed $option): bool => is_array($option))
            ->map(function (array $option, int $index): ?CarrierQuote {
                $amount = $this->findAmount($option);

                if ($amount === null) {
                    return null;
                }

                $company = $option['LogisticsCompany'] ?? $option['logisticsCompany'] ?? null;
                $name = $option['CompanyName'] ?? $option['companyName'] ?? $option['ServiceName'] ?? $option['Name'] ?? 'GIG international';

                return new CarrierQuote(
                    serviceCode: 'gig-intl-'.($company ?? $index),
                    serviceName: (string) $name,
                    amount: $amount,
                    currency: strtoupper((string) ($option['CurrencyCode'] ?? $option['Currency'] ?? 'NGN')),
                    isLive: true,
                    meta: array_filter(['logistics_company' => $company, 'delivery_type' => $option['DeliveryType'] ?? null], fn ($value) => $value !== null),
                );
            })
            ->filter()
            ->values();

        if ($quotes->isEmpty()) {
            throw new ShippingProviderException('GIG Logistics did not return an international price for this destination. It may not be supported.');
        }

        return $quotes;
    }

    /**
     * @throws ShippingProviderException
     */
    private function assertDomesticReady(ShipmentRequest $request): void
    {
        $missing = [];

        foreach (['gig_station_id' => 'GIG station', 'latitude' => 'latitude', 'longitude' => 'longitude', 'address' => 'address', 'phone' => 'phone'] as $key => $label) {
            if (blank($request->origin[$key] ?? null)) {
                $missing[] = "origin {$label}";
            }
        }

        foreach (['gig_station_id' => 'GIG station', 'latitude' => 'latitude', 'longitude' => 'longitude'] as $key => $label) {
            if (blank($request->destination[$key] ?? null)) {
                $missing[] = "destination {$label}";
            }
        }

        if ($missing !== []) {
            throw new ShippingProviderException('GIG Logistics needs: '.implode(', ', $missing).'. Set the origin in Admin → Settings and the destination on this order.');
        }

        $this->assertPackageComplete($request);
    }

    private function assertPackageComplete(ShipmentRequest $request): void
    {
        foreach (['weight', 'length', 'width', 'height'] as $dimension) {
            if ((float) ($request->package[$dimension] ?? 0) <= 0) {
                throw new ShippingProviderException('Enter the package weight and dimensions before contacting GIG Logistics.');
            }
        }
    }

    /**
     * Items are described individually but the parcel's measured weight and
     * size go on the first line, as GIG prices by package.
     *
     * @return array<int, array<string, mixed>>
     */
    private function domesticItems(ShipmentRequest $request): array
    {
        $shipmentType = (int) config('services.gig.shipment_type', 1);

        return [[
            'ItemName' => mb_substr(collect($request->items)->pluck('description')->implode(', '), 0, 150),
            'Description' => mb_substr(collect($request->items)->map(fn (array $item): string => "{$item['quantity']} × {$item['description']}")->implode('; '), 0, 250),
            'Quantity' => max(1, (int) $request->package['quantity']),
            'ShipmentType' => $shipmentType,
            'Weight' => (float) $request->package['weight'],
            'IsVolumetric' => false,
            'Length' => (float) $request->package['length'],
            'Width' => (float) $request->package['width'],
            'Height' => (float) $request->package['height'],
            'Value' => (float) $request->declaredValue,
        ]];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function internationalItems(ShipmentRequest $request): array
    {
        return collect($request->items)->map(fn (array $item): array => array_filter([
            'InternationalShipmentItemType' => (int) config('services.gig.intl_item_type', 0),
            'Description' => $item['description'],
            'Weight' => (float) $item['weight'] ?: null,
            'Quantity' => $item['quantity'],
            'Value' => (float) $item['value'],
            'HSCode' => $item['hs_code'],
        ], fn ($value) => $value !== null && $value !== ''))->values()->all();
    }

    /**
     * @return array{Weight: float, Length: float, Width: float, Height: float}
     */
    private function packageDimensions(ShipmentRequest $request): array
    {
        return [
            'Weight' => (float) $request->package['weight'],
            'Length' => (float) $request->package['length'],
            'Width' => (float) $request->package['width'],
            'Height' => (float) $request->package['height'],
        ];
    }

    /**
     * Only a country of origin that was actually recorded on the products; never guessed.
     *
     * @throws ShippingProviderException
     */
    private function manufacturerCountry(ShipmentRequest $request): string
    {
        $countries = collect($request->items)->pluck('country_of_origin')->filter()->unique();

        if ($countries->count() !== 1) {
            throw new ShippingProviderException('International shipments need the country of origin on every product in the parcel (and one country per parcel). Add it on the product pages.');
        }

        return (string) $countries->first();
    }

    /**
     * @param  array<string, mixed>  $point
     * @return array{Latitude: float, Longitude: float}
     */
    private function location(array $point): array
    {
        return ['Latitude' => (float) $point['latitude'], 'Longitude' => (float) $point['longitude']];
    }

    private function fullAddress(ShipmentRequest $request): string
    {
        $destination = $request->destination;

        return implode(', ', array_filter([$destination['address'], $destination['address_line_2'] ?? null, $destination['city'], $destination['state']]));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function findAmount(array $data): ?string
    {
        foreach (['GrandTotal', 'grandTotal', 'Total', 'total', 'TotalPrice', 'totalPrice', 'DeliveryPrice', 'deliveryPrice', 'Amount', 'amount', 'Price', 'price'] as $key) {
            $value = Arr::get($data, $key);

            if (is_numeric($value) && (float) $value >= 0) {
                return number_format((float) $value, 2, '.', '');
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ShippingProviderException
     */
    private function toCarrierShipment(array $data): CarrierShipment
    {
        $waybill = null;

        foreach (['Waybill', 'waybill', 'WaybillNumber', 'waybillNumber', 'waybill_number'] as $key) {
            $value = Arr::get($data, $key);

            if (is_scalar($value) && (string) $value !== '') {
                $waybill = (string) $value;
                break;
            }
        }

        if ($waybill === null) {
            // The booking may exist on GIG's side, so treat the outcome as unknown.
            throw new ShippingProviderTimeoutException('GIG Logistics answered but no waybill number was found in the response. Check the GIG dashboard before trying again.');
        }

        return new CarrierShipment(
            waybillNumber: $waybill,
            providerShipmentId: isset($data['PreShipmentMobileId']) ? (string) $data['PreShipmentMobileId'] : (isset($data['Id']) ? (string) $data['Id'] : null),
            cost: $this->findAmount($data),
            summary: Arr::only($data, ['Waybill', 'waybill', 'GrandTotal', 'DeliveryPrice', 'Status', 'status']),
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function trackingEntries(mixed $data): array
    {
        if (! is_array($data)) {
            return [];
        }

        if (array_is_list($data)) {
            return array_values(array_filter($data, 'is_array'));
        }

        foreach (['MobileShipmentTrackings', 'mobileShipmentTrackings', 'Trackings', 'trackings', 'History', 'history'] as $key) {
            if (isset($data[$key]) && is_array($data[$key])) {
                return array_values(array_filter($data[$key], 'is_array'));
            }
        }

        return [$data];
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    private function toTrackingUpdate(array $entry): ?TrackingUpdate
    {
        $status = $entry['Status'] ?? $entry['status'] ?? Arr::get($entry, 'ScanStatus.Incident') ?? Arr::get($entry, 'ScanStatus.Code') ?? $entry['TrackingType'] ?? null;

        if (! is_scalar($status) || (string) $status === '') {
            return null;
        }

        $description = Arr::get($entry, 'ScanStatus.Reason') ?? $entry['Description'] ?? $entry['description'] ?? null;
        $location = $entry['Location'] ?? $entry['location'] ?? $entry['ServiceCentreName'] ?? null;
        $time = $entry['DateTime'] ?? $entry['dateTime'] ?? $entry['DateCreated'] ?? $entry['dateCreated'] ?? null;

        try {
            $occurredAt = is_string($time) && $time !== '' ? CarbonImmutable::parse($time) : null;
        } catch (Throwable) {
            $occurredAt = null;
        }

        return new TrackingUpdate(
            status: self::mapStatus((string) $status.' '.(is_string($description) ? $description : '')),
            providerStatus: mb_substr((string) $status, 0, 150),
            description: is_string($description) ? mb_substr($description, 0, 500) : null,
            location: is_string($location) ? mb_substr($location, 0, 255) : null,
            occurredAt: $occurredAt,
        );
    }

    /**
     * Map GIG wording to internal statuses. GIG does not publish a status list,
     * so only unambiguous phrases are mapped; anything else returns null and
     * leaves the shipment's status unchanged.
     */
    public static function mapStatus(string $text): ?ShipmentStatus
    {
        $text = mb_strtolower($text);

        return match (true) {
            str_contains($text, 'cancel') => ShipmentStatus::Cancelled,
            str_contains($text, 'return') => ShipmentStatus::Returned,
            str_contains($text, 'out for delivery') => ShipmentStatus::OutForDelivery,
            (bool) preg_match('/\b(delivery failed|failed delivery|unsuccessful delivery|undelivered|not delivered)\b/', $text) => ShipmentStatus::DeliveryFailed,
            (bool) preg_match('/\bdelivered\b/', $text) => ShipmentStatus::Delivered,
            (bool) preg_match('/\b(in transit|departed|arrived at|transit)\b/', $text) => ShipmentStatus::InTransit,
            (bool) preg_match('/\b(picked up|pickup completed|collected)\b/', $text) => ShipmentStatus::PickedUp,
            (bool) preg_match('/\b(shipment created|created|captured)\b/', $text) => ShipmentStatus::Created,
            default => null,
        };
    }
}
