<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShippingZoneRequest;
use App\Models\ShippingZone;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Delivery zones (which destinations they cover) and the methods offered in each.
 */
class ShippingZoneController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(): View
    {
        return view('admin.shipping.index', [
            'zones' => ShippingZone::query()->with(['rules', 'methods'])->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.shipping.zone-form', ['zone' => new ShippingZone(['is_active' => true]), 'destinations' => '']);
    }

    public function store(ShippingZoneRequest $request): RedirectResponse
    {
        $zone = $this->save(new ShippingZone, $request);

        return redirect()->route('admin.shipping.index')->with('toast', "Zone {$zone->name} was created. Add delivery methods to it.");
    }

    public function edit(ShippingZone $zone): View
    {
        $zone->load('rules');

        return view('admin.shipping.zone-form', [
            'zone' => $zone,
            'destinations' => $zone->rules->map(fn ($rule): string => $rule->country_code === null ? '*' : ($rule->region ? "{$rule->country_code}:{$rule->region}" : $rule->country_code))->implode("\n"),
        ]);
    }

    public function update(ShippingZoneRequest $request, ShippingZone $zone): RedirectResponse
    {
        $this->save($zone, $request);

        return redirect()->route('admin.shipping.index')->with('toast', "Zone {$zone->name} was saved.");
    }

    public function destroy(ShippingZone $zone): RedirectResponse
    {
        $zone->delete();
        $this->audit->log('shipping.zone_deleted', null, "Deleted shipping zone {$zone->name}.");

        return redirect()->route('admin.shipping.index')->with('toast', "Zone {$zone->name} was deleted.");
    }

    private function save(ShippingZone $zone, ShippingZoneRequest $request): ShippingZone
    {
        DB::transaction(function () use ($zone, $request): void {
            $zone->fill($request->safe()->only(['name', 'sort_order']) + ['is_active' => $request->boolean('is_active')])->save();
            $zone->rules()->delete();

            foreach ($request->destinations() as [$country, $region]) {
                $zone->rules()->create(['country_code' => $country, 'region' => $region]);
            }
        });

        $this->audit->log('shipping.zone_saved', $zone, "Saved shipping zone {$zone->name}.");

        return $zone;
    }
}
