{{-- Shipments for an order: booking with a carrier, tracking history and manual status changes. --}}
@php
    $canManage = auth()->user()->can('manage-orders');
    $package = [
        'weight' => old('weight', $suggestedPackage['weight']),
        'length' => old('length', $suggestedPackage['length']),
        'width' => old('width', $suggestedPackage['width']),
        'height' => old('height', $suggestedPackage['height']),
    ];
    $defaultCarrier = old('carrier', $carriers['gig']['configured'] ? 'gig' : 'manual');
    $isInternational = strtoupper((string) $order->shippingAddress?->country_code) !== 'NG';
@endphp

<x-admin.form-section title="Fulfilment" icon="truck" description="Shipment status is tracked separately from the order status.">
    @error('shipment')<x-ui.alert type="error" class="mb-4">{{ $message }}</x-ui.alert>@enderror

    @foreach ($order->shipments as $shipment)
        <div @class(['mb-4 rounded-xl border p-4', 'border-line' => $shipment->status->value !== 'cancelled', 'border-line bg-surface opacity-75' => $shipment->status->value === 'cancelled'])>
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-semibold text-ink-900">{{ $shipment->carrierName() }} <span class="font-mono text-xs text-muted">{{ $shipment->reference }}</span></p>
                    <p class="text-sm text-muted">
                        Waybill: <span class="font-mono font-semibold">{{ $shipment->waybill_number ?? '—' }}</span>
                        @if ($shipment->shipping_cost !== null) · {{ App\Support\Money::format($shipment->shipping_cost, $shipment->currency) }} @endif
                        · by {{ $shipment->creator?->name ?? 'system' }}, {{ $shipment->created_at->format('j M, H:i') }}
                    </p>
                    @if ($shipment->tracking_url)
                        <a href="{{ $shipment->tracking_url }}" target="_blank" rel="noopener" class="text-sm font-semibold text-brand-700 hover:underline">Carrier tracking page</a>
                    @endif
                    @if ($shipment->last_error)
                        <p class="mt-1 text-sm text-red-600">{{ $shipment->last_error }}</p>
                    @endif
                </div>
                <x-ui.badge :color="$shipment->status->badgeColor()" dot>{{ $shipment->status->label() }}</x-ui.badge>
            </div>

            @if ($canManage && $shipment->status->value === 'pending')
                <div class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                    <p class="font-semibold">The carrier's answer was not received.</p>
                    <p>Check the carrier's dashboard. If the parcel was booked, enter its waybill; otherwise discard this attempt and book again.</p>
                    <form method="POST" action="{{ route('admin.shipments.resolve', $shipment) }}" class="mt-2 flex flex-wrap items-end gap-2" x-data="{ outcome: 'attach' }">
                        @csrf
                        <input type="hidden" name="outcome" :value="outcome">
                        <input name="waybill_number" placeholder="Waybill from the carrier" maxlength="100" class="h-9 rounded-lg border border-amber-300 bg-white px-3 text-sm">
                        <x-ui.button type="submit" size="sm" x-on:click="outcome = 'attach'">Attach waybill</x-ui.button>
                        <x-ui.button type="submit" size="sm" variant="secondary" x-on:click="outcome = 'discard'">Not booked: discard</x-ui.button>
                    </form>
                </div>
            @endif

            @if ($canManage && $shipment->waybill_number && ! in_array($shipment->status->value, ['cancelled', 'pending'], true))
                <div class="mt-3 flex flex-wrap gap-2">
                    @if ($shipment->provider === 'gig')
                        <form method="POST" action="{{ route('admin.shipments.refresh', $shipment) }}">
                            @csrf
                            <x-ui.button type="submit" size="sm" variant="secondary" icon="arrow-path">Refresh tracking</x-ui.button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.shipments.status', $shipment) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <label for="shipment-status-{{ $shipment->id }}" class="sr-only">New shipment status</label>
                        <select id="shipment-status-{{ $shipment->id }}" name="status" class="h-9 rounded-lg border border-slate-300 px-2 text-sm">
                            @foreach (App\Enums\ShipmentStatus::manualOptions() as $value => $label)
                                <option value="{{ $value }}" @selected($shipment->status->value === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <input name="note" placeholder="Note (optional)" maxlength="300" class="h-9 w-40 rounded-lg border border-slate-300 px-2 text-sm">
                        <x-ui.button type="submit" size="sm" variant="ghost">Set status</x-ui.button>
                    </form>
                </div>
            @endif

            @if ($shipment->trackingEvents->isNotEmpty())
                <ol class="mt-3 space-y-1.5 border-t border-line pt-3 text-sm">
                    @foreach ($shipment->trackingEvents as $event)
                        <li class="flex gap-2">
                            <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-brand-500"></span>
                            <span>
                                <span class="font-semibold">{{ $event->status->label() }}</span>
                                <span class="text-muted">· {{ $event->occurred_at?->format('j M, H:i') }}{{ $event->location ? ' · '.$event->location : '' }}</span>
                                @if ($event->description || $event->provider_status !== $event->status->label())
                                    <span class="block text-xs text-muted">{{ $event->provider_status }}{{ $event->description ? ' — '.$event->description : '' }}</span>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    @endforeach

    @if ($shipBlocker)
        @unless ($order->shipments->contains(fn ($shipment) => $shipment->status->isActive()))
            <p class="text-sm text-muted">{{ $shipBlocker }}</p>
        @endunless
    @elseif ($canManage)
        <form method="POST" action="{{ route('admin.orders.shipments.store', $order) }}" class="space-y-4" x-data="{ carrier: @js($defaultCarrier) }">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <label for="carrier" class="text-sm font-medium text-ink-800">Carrier</label>
                    <select id="carrier" name="carrier" x-model="carrier" class="h-11 rounded-xl border border-slate-300 px-3 text-sm">
                        @foreach ($carriers as $key => $carrier)
                            <option value="{{ $key }}" @disabled(! $carrier['configured'])>{{ $carrier['name'] }}{{ $carrier['configured'] ? '' : ' (not set up)' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end pb-2">
                    <input type="hidden" name="is_fragile" value="0">
                    <x-ui.checkbox name="is_fragile" label="Fragile — handle with care" :checked="old('is_fragile', $suggestedPackage['is_fragile'])" />
                </div>
            </div>

            <fieldset>
                <legend class="text-sm font-medium text-ink-800">Package (kg / cm)</legend>
                <div class="mt-1.5 grid grid-cols-2 gap-3 sm:grid-cols-5">
                    @foreach (['weight' => 'Weight kg', 'length' => 'Length', 'width' => 'Width', 'height' => 'Height'] as $field => $label)
                        <div>
                            <label for="pkg-{{ $field }}" class="text-xs text-muted">{{ $label }}</label>
                            <input id="pkg-{{ $field }}" name="{{ $field }}" type="number" step="0.01" min="0.01" value="{{ $package[$field] }}" required
                                @class(['h-10 w-full rounded-lg border px-2 text-sm', 'border-red-400' => $errors->has($field), 'border-slate-300' => ! $errors->has($field)])>
                        </div>
                    @endforeach
                    <div>
                        <label for="pkg-qty" class="text-xs text-muted">Parcels</label>
                        <input id="pkg-qty" name="package_quantity" type="number" min="1" max="50" value="{{ old('package_quantity', $suggestedPackage['quantity']) }}" class="h-10 w-full rounded-lg border border-slate-300 px-2 text-sm">
                    </div>
                </div>
                @if (in_array(null, $package, true))
                    <p class="mt-1 text-xs text-amber-700">Some products have no weight or dimensions. Measure the parcel and enter them.</p>
                @endif
                @foreach (['weight', 'length', 'width', 'height'] as $field)
                    @error($field)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                @endforeach
                <input name="notes" value="{{ old('notes', $suggestedPackage['notes']) }}" placeholder="Handling notes (optional)" maxlength="255" class="mt-3 h-10 w-full rounded-lg border border-slate-300 px-3 text-sm">
            </fieldset>

            {{-- GIG Logistics: live quotes --}}
            <div x-show="carrier === 'gig'" x-cloak class="space-y-3 rounded-xl bg-surface p-4">
                @if ($isInternational)
                    <p class="text-sm text-muted">International parcel to {{ $order->shippingAddress?->countryName() }}. GIG prices it from the address, package and declared value.</p>
                @else
                    @if ($gigError)
                        <p class="text-sm text-red-600">{{ $gigError }}</p>
                    @endif
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div class="sm:col-span-3">
                            <label for="destination_station_id" class="text-xs text-muted">Destination GIG station</label>
                            @if ($gigStations)
                                <select id="destination_station_id" name="destination_station_id" class="h-10 w-full rounded-lg border border-slate-300 px-2 text-sm">
                                    <option value="">Choose the station nearest to {{ $order->shippingAddress?->city }}, {{ $order->shippingAddress?->state }}</option>
                                    @foreach ($gigStations as $id => $name)
                                        <option value="{{ $id }}" @selected((string) old('destination_station_id') === (string) $id)>{{ $name }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input id="destination_station_id" name="destination_station_id" type="number" value="{{ old('destination_station_id') }}" placeholder="Station ID" class="h-10 w-full rounded-lg border border-slate-300 px-2 text-sm">
                            @endif
                        </div>
                        <div>
                            <label for="destination_latitude" class="text-xs text-muted">Delivery latitude</label>
                            <input id="destination_latitude" name="destination_latitude" value="{{ old('destination_latitude') }}" inputmode="decimal" placeholder="6.5244" class="h-10 w-full rounded-lg border border-slate-300 px-2 text-sm">
                        </div>
                        <div>
                            <label for="destination_longitude" class="text-xs text-muted">Delivery longitude</label>
                            <input id="destination_longitude" name="destination_longitude" value="{{ old('destination_longitude') }}" inputmode="decimal" placeholder="3.3792" class="h-10 w-full rounded-lg border border-slate-300 px-2 text-sm">
                        </div>
                        <p class="self-end text-xs text-muted">GIG prices door delivery from map coordinates. Copy them from a map pin of the address.</p>
                    </div>
                @endif

                <x-ui.button type="submit" size="sm" variant="secondary" formaction="{{ route('admin.orders.shipments.quote', $order) }}" icon="bolt">Get live GIG price</x-ui.button>

                @php
                    $gigQuotes = $quotes->where('provider', 'gig');
                @endphp
                @if ($gigQuotes->isNotEmpty())
                    <fieldset class="space-y-2">
                        <legend class="text-xs font-semibold text-muted">Live prices (valid for 12 hours)</legend>
                        @foreach ($gigQuotes as $quote)
                            <label class="flex items-center justify-between gap-3 rounded-lg border border-line bg-white px-3 py-2 text-sm">
                                <span class="flex items-center gap-2"><input type="radio" name="quote_id" value="{{ $quote->id }}" @checked($loop->first) class="accent-brand-600"> {{ $quote->service_name }}</span>
                                <span class="font-semibold">{{ App\Support\Money::format($quote->amount, $quote->currency) }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                @endif
                @error('quote_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            {{-- Manual courier --}}
            <div x-show="carrier === 'manual'" x-cloak class="grid gap-3 rounded-xl bg-surface p-4 sm:grid-cols-2">
                <x-ui.input name="carrier_name" label="Courier name" placeholder="e.g. GIG (booked on dashboard), DHL, dispatch rider" maxlength="100" />
                <x-ui.input name="waybill_number" label="Waybill / tracking number" maxlength="100" />
                <x-ui.input name="tracking_url" type="url" label="Tracking link (optional)" placeholder="https://" />
                <x-ui.input name="cost" type="number" step="0.01" min="0" label="Cost paid (₦, optional)" />
            </div>

            <x-ui.button type="submit" icon="truck">Create shipment</x-ui.button>
        </form>
    @endif
</x-admin.form-section>
