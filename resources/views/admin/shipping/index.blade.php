<x-layouts.admin title="Shipping" subtitle="Delivery zones and the methods offered in each. The most specific zone for an address wins.">
    <x-slot:actions>
        <x-ui.button :href="route('admin.shipping.zones.create')" icon="plus">New zone</x-ui.button>
    </x-slot:actions>

    @if ($zones->isEmpty())
        <x-ui.empty-state icon="truck" title="No delivery zones yet" description="Customers cannot check out until at least one zone covers their address." />
    @else
        <div class="space-y-5">
            @foreach ($zones as $zone)
                <section class="rounded-2xl border border-line bg-white shadow-card">
                    <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
                        <div class="min-w-0">
                            <h2 class="flex items-center gap-2 font-bold text-ink-900">{{ $zone->name }} @unless ($zone->is_active)<x-ui.badge color="slate">Inactive</x-ui.badge>@endunless</h2>
                            <p class="text-sm text-muted">{{ $zone->coverageLabel() }}</p>
                        </div>
                        <div class="flex gap-2">
                            <x-ui.button :href="route('admin.shipping.methods.create', $zone)" size="sm" variant="secondary" icon="plus">Method</x-ui.button>
                            <x-ui.button :href="route('admin.shipping.zones.edit', $zone)" size="sm" variant="ghost">Edit zone</x-ui.button>
                        </div>
                    </header>
                    @if ($zone->methods->isEmpty())
                        <p class="px-5 py-4 text-sm text-muted">No delivery methods in this zone yet.</p>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($zone->methods as $method)
                                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                                    <span class="min-w-0">
                                        <a href="{{ route('admin.shipping.methods.edit', [$zone, $method]) }}" class="font-semibold text-ink-900 hover:text-brand-700">{{ $method->name }}</a>
                                        <span class="block text-xs text-muted">{{ $method->type->label() }}{{ $method->delivery_estimate ? ' · '.$method->delivery_estimate : '' }}</span>
                                    </span>
                                    <span class="flex flex-wrap items-center gap-2 text-sm">
                                        <span class="font-semibold">{{ App\Support\Money::format($method->base_rate) }}</span>
                                        @if ((float) $method->per_kg_rate > 0)<span class="text-muted">+ {{ App\Support\Money::format($method->per_kg_rate) }}/kg</span>@endif
                                        @if ($method->free_shipping_threshold !== null)<x-ui.badge color="green">Free over {{ App\Support\Money::format($method->free_shipping_threshold) }}</x-ui.badge>@endif
                                        @unless ($method->is_active)<x-ui.badge color="slate">Inactive</x-ui.badge>@endunless
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>
    @endif
</x-layouts.admin>
