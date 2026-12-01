<?php

namespace App\Services\Shipping;

use App\Data\Shipping\CarrierQuote;
use App\Data\Shipping\TrackingUpdate;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShipmentStatus;
use App\Exceptions\ShippingProviderException;
use App\Exceptions\ShippingProviderTimeoutException;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\ShippingRateQuote;
use App\Models\User;
use App\Notifications\ShipmentUpdate;
use App\Services\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates and updates shipments for orders. Carrier failures never touch the
 * order or payment: a shipment row records what happened, and an unknown
 * booking outcome (timeout) blocks a second booking until staff resolve it.
 */
class ShipmentService
{
    public function __construct(
        private CarrierRegistry $carriers,
        private ShipmentRequestBuilder $builder,
        private AuditLogger $audit,
    ) {}

    /**
     * Why the order cannot be shipped yet, or null when it can.
     */
    public function ineligibilityReason(Order $order): ?string
    {
        return match (true) {
            ! in_array($order->payment_status, [PaymentStatus::Successful, PaymentStatus::PartiallyRefunded], true) => 'Only paid orders can be shipped.',
            ! in_array($order->status, [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::ReadyForDispatch, OrderStatus::Shipped], true) => "An order that is {$order->status->label()} cannot be shipped.",
            $order->shippingAddress()->doesntExist() => 'This order has no delivery address.',
            $this->activeShipment($order) !== null => 'This order already has a shipment. Cancel it before creating another.',
            default => null,
        };
    }

    public function activeShipment(Order $order): ?Shipment
    {
        return $order->shipments()->where('status', '!=', ShipmentStatus::Cancelled)->first();
    }

    /**
     * Ask a carrier for prices and keep them for this order.
     *
     * @param  array{weight: string, length: string, width: string, height: string, quantity?: int, is_fragile?: bool, notes?: ?string}  $package
     * @param  array{latitude?: ?string, longitude?: ?string, gig_station_id?: ?string}  $destination
     * @return Collection<int, ShippingRateQuote>
     *
     * @throws ShippingProviderException|ValidationException
     */
    public function quote(Order $order, string $carrierKey, array $package, array $destination, User $user): Collection
    {
        $this->assertShippable($order);
        $carrier = $this->carriers->get($carrierKey);
        $request = $this->builder->build($order, $package, $destination);
        $this->assertDestinationAllowed($order, $request->isInternational());

        return $carrier->quote($request)->map(fn (CarrierQuote $quote): ShippingRateQuote => ShippingRateQuote::create([
            'order_id' => $order->id,
            'provider' => $carrier->key(),
            'service_code' => $quote->serviceCode,
            'service_name' => $quote->serviceName,
            'amount' => $quote->amount,
            'currency' => $quote->currency,
            'is_live' => $quote->isLive,
            'provider_quote_reference' => $quote->reference,
            'request' => ['package' => $request->package, 'destination' => array_intersect_key($request->destination, array_flip(['city', 'state', 'country_code', 'gig_station_id', 'latitude', 'longitude']))],
            'meta' => $quote->meta,
            'requested_by' => $user->id,
            'expires_at' => now()->addHours(12),
        ]));
    }

    /**
     * Book a shipment with a carrier.
     *
     * @param  array{weight: string, length: string, width: string, height: string, quantity?: int, is_fragile?: bool, notes?: ?string}  $package
     * @param  array{latitude?: ?string, longitude?: ?string, gig_station_id?: ?string}  $destination
     * @param  array{quote_id?: ?int, waybill_number?: ?string, carrier_name?: ?string, tracking_url?: ?string, cost?: ?string}  $choice
     *
     * @throws ShippingProviderException|ValidationException
     */
    public function create(Order $order, string $carrierKey, array $package, array $destination, array $choice, User $user): Shipment
    {
        $carrier = $this->carriers->get($carrierKey);

        if (! $carrier->isConfigured()) {
            throw new ShippingProviderException("{$carrier->name()} is not set up yet.");
        }

        $request = $this->builder->build($order, $package, $destination);
        $this->assertDestinationAllowed($order, $request->isInternational());
        $quote = $this->resolveQuote($order, $carrier->key(), $choice);

        // Reserve the slot first so a double click or a second admin cannot book twice.
        $shipment = DB::transaction(function () use ($order, $carrier, $request, $quote, $user): Shipment {
            Order::query()->lockForUpdate()->findOrFail($order->id);
            $this->assertShippable($order);

            return $order->shipments()->create([
                'reference' => 'SHP-'.Str::upper(Str::random(10)),
                'provider' => $carrier->key(),
                'service_name' => $quote->serviceName,
                'shipping_cost' => $quote->amount,
                'currency' => $quote->currency,
                'status' => ShipmentStatus::Pending,
                'origin' => array_intersect_key($request->origin, array_flip(['name', 'city', 'state', 'gig_station_id'])),
                'destination' => array_intersect_key($request->destination, array_flip(['city', 'state', 'country_code', 'gig_station_id'])),
                'package' => $request->package,
                'created_by' => $user->id,
            ]);
        });

        $shipment->items()->createMany(collect($request->items)->map(fn (array $item): array => [
            'order_item_id' => $item['order_item_id'],
            'description' => $item['description'],
            'quantity' => $item['quantity'],
            'declared_value' => $item['value'],
            'hs_code' => $item['hs_code'],
            'country_of_origin' => $item['country_of_origin'],
        ])->all());

        try {
            $booked = $carrier->createShipment($request, $quote);
        } catch (ShippingProviderTimeoutException $exception) {
            $shipment->update(['last_error' => mb_substr($exception->getMessage(), 0, 500)]);
            $this->audit->log('shipment.unknown_outcome', $order, "Shipment {$shipment->reference} for order {$order->number}: carrier outcome unknown.");

            throw $exception;
        } catch (ShippingProviderException $exception) {
            $shipment->update(['status' => ShipmentStatus::Cancelled, 'last_error' => mb_substr($exception->getMessage(), 0, 500)]);

            throw $exception;
        }

        $this->markBooked($shipment, $booked->waybillNumber, $booked->providerShipmentId, $booked->cost, $choice['tracking_url'] ?? $carrier->trackingUrl($booked->waybillNumber), $booked->estimatedDeliveryDate, $carrier->supportsTracking());
        $this->audit->log('shipment.created', $order, "Shipment {$shipment->reference} ({$carrier->name()}, waybill {$booked->waybillNumber}) created for order {$order->number}.");

        return $shipment->refresh();
    }

    /**
     * Resolve a shipment whose booking outcome was unknown: either the carrier
     * did book it (staff enter the waybill they found) or it should be discarded.
     *
     * @throws ValidationException
     */
    public function resolvePending(Shipment $shipment, ?string $waybillNumber, User $user): Shipment
    {
        if ($shipment->status !== ShipmentStatus::Pending) {
            throw ValidationException::withMessages(['shipment' => 'Only a pending shipment can be resolved.']);
        }

        if (filled($waybillNumber)) {
            $carrier = $this->carriers->get($shipment->provider);
            $this->markBooked($shipment, trim($waybillNumber), null, null, $carrier->trackingUrl(trim($waybillNumber)), null, $carrier->supportsTracking());
            $this->audit->log('shipment.waybill_attached', $shipment->order, "Waybill {$waybillNumber} attached to shipment {$shipment->reference} by staff.");
        } else {
            $shipment->update(['status' => ShipmentStatus::Cancelled]);
            $this->audit->log('shipment.discarded', $shipment->order, "Pending shipment {$shipment->reference} discarded after checking with the carrier.");
        }

        return $shipment->refresh();
    }

    /**
     * Staff change a shipment's status by hand (manual couriers, corrections, cancellations).
     *
     * @throws ValidationException
     */
    public function setStatus(Shipment $shipment, ShipmentStatus $status, ?string $note, User $user): Shipment
    {
        if ($shipment->status === ShipmentStatus::Cancelled) {
            throw ValidationException::withMessages(['status' => 'A cancelled shipment cannot be changed.']);
        }

        $from = $shipment->status;

        $this->applyTracking($shipment, collect([new TrackingUpdate(
            status: $status,
            providerStatus: 'Updated by staff',
            description: $note ?: $status->label(),
            occurredAt: now()->toImmutable(),
        )]));

        $this->audit->log('shipment.status_changed', $shipment->order, "Shipment {$shipment->reference}: {$from->label()} → {$status->label()}.", array_filter(['note' => $note]));

        return $shipment->refresh();
    }

    /**
     * Store new tracking events (duplicates are ignored) and move the shipment to
     * the latest recognised status. Emails the customer once per meaningful status.
     *
     * @param  Collection<int, TrackingUpdate>  $updates
     */
    public function applyTracking(Shipment $shipment, Collection $updates): Shipment
    {
        $latest = null;

        foreach ($updates as $update) {
            try {
                $shipment->trackingEvents()->create([
                    'status' => ($update->status ?? $shipment->status)->value,
                    'provider_status' => $update->providerStatus,
                    'description' => $update->description,
                    'location' => $update->location,
                    'occurred_at' => $update->occurredAt ?? now(),
                    'fingerprint' => $update->fingerprint(),
                ]);
            } catch (UniqueConstraintViolationException) {
                // Already recorded on an earlier sync.
            }

            if ($update->status !== null && ($latest === null || ($update->occurredAt?->getTimestamp() ?? PHP_INT_MAX) >= ($latest->occurredAt?->getTimestamp() ?? 0))) {
                $latest = $update;
            }
        }

        if ($latest !== null && $latest->status !== $shipment->status) {
            $shipment->status = $latest->status;
            $shipment->shipped_at ??= in_array($latest->status, [ShipmentStatus::PickedUp, ShipmentStatus::InTransit, ShipmentStatus::OutForDelivery, ShipmentStatus::Delivered], true) ? now() : null;
            $shipment->delivered_at = $latest->status === ShipmentStatus::Delivered ? ($latest->occurredAt ?? now()) : $shipment->delivered_at;

            if ($latest->status->isFinal()) {
                $shipment->next_tracking_at = null;
            }

            $shipment->save();
        }

        $this->notifyCustomer($shipment);

        return $shipment;
    }

    private function markBooked(Shipment $shipment, string $waybill, ?string $providerId, ?string $cost, ?string $trackingUrl, ?string $estimatedDelivery, bool $tracksAutomatically): void
    {
        $shipment->fill([
            'waybill_number' => $waybill,
            'provider_shipment_id' => $providerId,
            'shipping_cost' => $cost ?? $shipment->shipping_cost,
            'tracking_url' => $trackingUrl,
            'estimated_delivery_date' => $estimatedDelivery,
            'last_error' => null,
            'next_tracking_at' => $tracksAutomatically ? now()->addMinutes((int) config('shipping.tracking.interval_minutes')) : null,
        ])->save();

        $this->applyTracking($shipment, collect([new TrackingUpdate(
            status: ShipmentStatus::Created,
            providerStatus: 'Shipment created',
            description: "Booked with {$shipment->carrierName()}, waybill {$waybill}.",
            occurredAt: now()->toImmutable(),
        )]));
    }

    private function notifyCustomer(Shipment $shipment): void
    {
        $status = $shipment->status;

        if (! $status->notifiesCustomer() || $shipment->customer_notified_status === $status) {
            return;
        }

        $updated = Shipment::query()
            ->whereKey($shipment->id)
            ->where(fn ($query) => $query->whereNull('customer_notified_status')->orWhere('customer_notified_status', '!=', $status->value))
            ->update(['customer_notified_status' => $status->value, 'customer_notified_status_at' => now()]);

        // Another worker already sent this status.
        if ($updated === 0) {
            return;
        }

        $shipment->customer_notified_status = $status;
        $order = $shipment->order()->firstOrFail();

        Notification::route('mail', [$order->email => $order->customer_name])->notify(new ShipmentUpdate($shipment, $status));
    }

    /**
     * @param  array{quote_id?: ?int, waybill_number?: ?string, carrier_name?: ?string, tracking_url?: ?string, cost?: ?string}  $choice
     *
     * @throws ValidationException
     */
    private function resolveQuote(Order $order, string $carrierKey, array $choice): CarrierQuote
    {
        if ($carrierKey === ManualCarrier::KEY) {
            return new CarrierQuote(
                serviceCode: 'manual',
                serviceName: filled($choice['carrier_name'] ?? null) ? (string) $choice['carrier_name'] : 'Courier',
                amount: bcadd((string) ($choice['cost'] ?? '0'), '0', 2),
                currency: 'NGN',
                isLive: false,
                meta: ['waybill_number' => $choice['waybill_number'] ?? null],
            );
        }

        $stored = ShippingRateQuote::query()
            ->where('order_id', $order->id)
            ->where('provider', $carrierKey)
            ->find($choice['quote_id'] ?? 0);

        if ($stored === null || ! $stored->isUsable()) {
            throw ValidationException::withMessages(['quote_id' => 'Get a fresh quote and choose a delivery service first.']);
        }

        return new CarrierQuote($stored->service_code, $stored->service_name, (string) $stored->amount, $stored->currency, $stored->is_live, $stored->provider_quote_reference, null, $stored->meta ?? []);
    }

    /**
     * @throws ValidationException
     */
    private function assertShippable(Order $order): void
    {
        if (($reason = $this->ineligibilityReason($order)) !== null) {
            throw ValidationException::withMessages(['shipment' => $reason]);
        }
    }

    /**
     * Blocked destinations and products flagged as domestic-only.
     *
     * @throws ValidationException
     */
    private function assertDestinationAllowed(Order $order, bool $international): void
    {
        $country = strtoupper((string) $order->shippingAddress?->country_code);

        if (in_array($country, (array) config('shipping.blocked_countries'), true)) {
            throw ValidationException::withMessages(['shipment' => "The store does not ship to {$country}."]);
        }

        if ($international) {
            $restricted = $order->items->filter(fn ($item): bool => $item->product !== null && ! $item->product->ships_internationally);

            if ($restricted->isNotEmpty()) {
                throw ValidationException::withMessages(['shipment' => 'These items cannot be shipped abroad: '.$restricted->pluck('product_name')->implode(', ').'.']);
            }
        }
    }
}
