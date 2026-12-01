<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ShipmentStatus;
use App\Exceptions\ShippingProviderException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Shipping\CarrierRegistry;
use App\Services\Shipping\ShipmentService;
use App\Services\Shipping\ShipmentTrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Fulfilment actions on the admin order page: quotes, booking, tracking and status changes.
 */
class ShipmentController extends Controller
{
    public function __construct(private ShipmentService $shipments, private CarrierRegistry $carriers) {}

    public function quote(Request $request, Order $order): RedirectResponse
    {
        $data = $this->validatePackage($request);

        try {
            $quotes = $this->shipments->quote($order, $data['carrier'], $data['package'], $data['destination'], $request->user());
        } catch (ShippingProviderException $exception) {
            return back()->withInput()->withErrors(['shipment' => $exception->getMessage()]);
        }

        return back()->withInput()->with('toast', $quotes->isEmpty() ? 'The carrier returned no delivery options.' : 'Live prices received. Choose a service to book.');
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        $data = $this->validatePackage($request);
        $choice = $request->validate([
            'quote_id' => [Rule::requiredIf($data['carrier'] !== 'manual'), 'nullable', 'integer'],
            'waybill_number' => [Rule::requiredIf($data['carrier'] === 'manual'), 'nullable', 'string', 'max:100'],
            'carrier_name' => [Rule::requiredIf($data['carrier'] === 'manual'), 'nullable', 'string', 'max:100'],
            'tracking_url' => ['nullable', 'url:https', 'max:500'],
            'cost' => ['nullable', 'decimal:0,2', 'min:0'],
        ]);

        try {
            $shipment = $this->shipments->create($order, $data['carrier'], $data['package'], $data['destination'], $choice, $request->user());
        } catch (ShippingProviderException $exception) {
            return back()->withInput()->withErrors(['shipment' => $exception->getMessage()]);
        }

        return back()->with('toast', "Shipment created. Waybill {$shipment->waybill_number}.");
    }

    public function resolve(Request $request, Shipment $shipment): RedirectResponse
    {
        $validated = $request->validate([
            'outcome' => ['required', Rule::in(['attach', 'discard'])],
            'waybill_number' => ['required_if:outcome,attach', 'nullable', 'string', 'max:100'],
        ]);

        $this->shipments->resolvePending($shipment, $validated['outcome'] === 'attach' ? $validated['waybill_number'] : null, $request->user());

        return back()->with('toast', $validated['outcome'] === 'attach' ? 'Waybill attached.' : 'Pending shipment discarded. You can book again.');
    }

    public function updateStatus(Request $request, Shipment $shipment): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(ShipmentStatus::manualOptions()))],
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        $this->shipments->setStatus($shipment, ShipmentStatus::from($validated['status']), $validated['note'] ?? null, $request->user());

        return back()->with('toast', 'Shipment status updated.');
    }

    public function refresh(Shipment $shipment, ShipmentTrackingService $tracking): RedirectResponse
    {
        try {
            $tracking->sync($shipment, throw: true);
        } catch (ShippingProviderException $exception) {
            return back()->withErrors(['shipment' => $exception->getMessage()]);
        }

        return back()->with('toast', 'Tracking refreshed.');
    }

    /**
     * @return array{carrier: string, package: array{weight: string, length: string, width: string, height: string, quantity: int, is_fragile: bool, notes: ?string}, destination: array{latitude: ?string, longitude: ?string, gig_station_id: ?string}}
     */
    private function validatePackage(Request $request): array
    {
        $validated = $request->validate([
            'carrier' => ['required', Rule::in(array_keys($this->carriers->all()))],
            'weight' => ['required', 'decimal:0,3', 'gt:0', 'max:1000'],
            'length' => ['required', 'decimal:0,2', 'gt:0', 'max:500'],
            'width' => ['required', 'decimal:0,2', 'gt:0', 'max:500'],
            'height' => ['required', 'decimal:0,2', 'gt:0', 'max:500'],
            'package_quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'is_fragile' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
            'destination_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'destination_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'destination_station_id' => ['nullable', 'integer'],
        ], [
            'weight.required' => 'Enter the package weight.',
            '*.gt' => 'Enter a value above zero.',
        ]);

        return [
            'carrier' => $validated['carrier'],
            'package' => [
                'weight' => (string) $validated['weight'],
                'length' => (string) $validated['length'],
                'width' => (string) $validated['width'],
                'height' => (string) $validated['height'],
                'quantity' => (int) ($validated['package_quantity'] ?? 1),
                'is_fragile' => $request->boolean('is_fragile'),
                'notes' => $validated['notes'] ?? null,
            ],
            'destination' => [
                'latitude' => isset($validated['destination_latitude']) ? (string) $validated['destination_latitude'] : null,
                'longitude' => isset($validated['destination_longitude']) ? (string) $validated['destination_longitude'] : null,
                'gig_station_id' => isset($validated['destination_station_id']) ? (string) $validated['destination_station_id'] : null,
            ],
        ];
    }
}
