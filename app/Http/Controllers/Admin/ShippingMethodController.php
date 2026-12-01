<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ShippingMethodType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShippingMethodRequest;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ShippingMethodController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function create(ShippingZone $zone): View
    {
        return view('admin.shipping.method-form', [
            'zone' => $zone,
            'method' => new ShippingMethod(['type' => ShippingMethodType::FlatRate, 'base_rate' => '0', 'per_kg_rate' => '0', 'is_active' => true]),
        ]);
    }

    public function store(ShippingMethodRequest $request, ShippingZone $zone): RedirectResponse
    {
        $method = $zone->methods()->create($request->validated() + ['is_active' => $request->boolean('is_active')]);
        $this->audit->log('shipping.method_saved', $method, "Created delivery method {$method->name} in {$zone->name}.");

        return redirect()->route('admin.shipping.index')->with('toast', "{$method->name} was added to {$zone->name}.");
    }

    public function edit(ShippingZone $zone, ShippingMethod $method): View
    {
        abort_unless($method->shipping_zone_id === $zone->id, 404);

        return view('admin.shipping.method-form', ['zone' => $zone, 'method' => $method]);
    }

    public function update(ShippingMethodRequest $request, ShippingZone $zone, ShippingMethod $method): RedirectResponse
    {
        abort_unless($method->shipping_zone_id === $zone->id, 404);

        $method->update($request->validated() + ['is_active' => $request->boolean('is_active')]);
        $this->audit->log('shipping.method_saved', $method, "Updated delivery method {$method->name}.");

        return redirect()->route('admin.shipping.index')->with('toast', "{$method->name} was saved.");
    }

    public function destroy(ShippingZone $zone, ShippingMethod $method): RedirectResponse
    {
        abort_unless($method->shipping_zone_id === $zone->id, 404);

        $method->delete();
        $this->audit->log('shipping.method_deleted', null, "Deleted delivery method {$method->name}.");

        return redirect()->route('admin.shipping.index')->with('toast', "{$method->name} was deleted.");
    }
}
