@php
    $money = fn ($value) => App\Support\Money::format($value, 'NGN');
    $query = request()->only(['range', 'from', 'to']);
@endphp

<x-layouts.admin title="Reports" :subtitle="$from->format('j M Y').' – '.$to->format('j M Y').' · amounts in NGN'">
    <x-slot:actions>
        <x-ui.button :href="route('admin.reports.export', ['type' => 'orders'] + $query)" variant="secondary" size="sm">Orders CSV</x-ui.button>
        <x-ui.button :href="route('admin.reports.export', ['type' => 'products'] + $query)" variant="secondary" size="sm">Product sales CSV</x-ui.button>
    </x-slot:actions>

    <form method="GET" class="mb-6 flex flex-wrap items-end gap-2 rounded-2xl border border-line bg-white p-4 shadow-card" x-data="{ range: @js($range) }">
        @foreach (['7d' => 'Last 7 days', '30d' => 'Last 30 days', '90d' => 'Last 90 days', 'month' => 'This month', 'year' => 'This year', 'custom' => 'Custom'] as $value => $label)
            <label class="cursor-pointer">
                <input type="radio" name="range" value="{{ $value }}" x-model="range" class="peer sr-only" @if ($value !== 'custom') x-on:change="$el.form.submit()" @endif>
                <span class="block rounded-full px-3.5 py-1.5 text-sm font-semibold ring-1 ring-line peer-checked:bg-ink-900 peer-checked:text-white">{{ $label }}</span>
            </label>
        @endforeach
        <div x-show="range === 'custom'" x-cloak class="flex flex-wrap items-end gap-2">
            <input type="date" name="from" value="{{ request('from', $from->toDateString()) }}" aria-label="From" class="h-9 rounded-lg border border-slate-300 px-2 text-sm">
            <input type="date" name="to" value="{{ request('to', $to->toDateString()) }}" aria-label="To" class="h-9 rounded-lg border border-slate-300 px-2 text-sm">
            <x-ui.button type="submit" size="sm">Apply</x-ui.button>
        </div>
    </form>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-admin.stat-card label="Gross sales" :value="$money($summary['gross_sales'])" icon="star" tone="brand" :hint="$summary['paid_orders'].' paid '.str('order')->plural($summary['paid_orders'])" />
        <x-admin.stat-card label="Refunds" :value="$money($summary['refunds'])" icon="arrow-path" tone="red" hint="Refunded in this period" />
        <x-admin.stat-card label="Net revenue" :value="$money($summary['net_revenue'])" icon="check-circle" tone="green" hint="Gross sales minus refunds" />
        <x-admin.stat-card label="Average order" :value="$money($summary['average_order_value'])" icon="cart" tone="violet" hint="Per paid order" />
        <x-admin.stat-card label="Orders placed" :value="number_format($summary['orders_placed'])" icon="cube" tone="slate" />
        <x-admin.stat-card label="Awaiting payment" :value="number_format($summary['pending_payment'])" icon="clock" tone="amber" hint="Not counted as revenue" />
        <x-admin.stat-card label="Cancelled" :value="number_format($summary['cancelled'])" icon="x-circle" tone="red" />
        <x-admin.stat-card label="To dispatch now" :value="number_format($summary['awaiting_dispatch'])" icon="truck" tone="brand" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        @foreach (['best_products' => 'Best-selling products', 'best_categories' => 'Top categories', 'best_brands' => 'Top brands'] as $key => $heading)
            <x-admin.form-section :title="$heading" icon="star">
                @forelse ($summary[$key] as $row)
                    <div class="flex items-center justify-between gap-3 border-b border-line py-2 text-sm last:border-0">
                        <span class="min-w-0 truncate">{{ $row['name'] }}</span>
                        <span class="shrink-0 text-right"><span class="font-semibold">{{ $money($row['revenue']) }}</span><span class="block text-xs text-muted">{{ $row['quantity'] }} sold</span></span>
                    </div>
                @empty
                    <p class="text-sm text-muted">No paid sales in this period.</p>
                @endforelse
            </x-admin.form-section>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <x-admin.form-section title="Stock alerts" icon="warning">
            <a href="{{ route('admin.products.index', ['stock' => 'low_stock']) }}" class="flex justify-between py-1.5 text-sm hover:text-brand-700"><span>Low stock</span><span class="font-bold text-amber-700">{{ $summary['low_stock'] }}</span></a>
            <a href="{{ route('admin.products.index', ['stock' => 'out_of_stock']) }}" class="flex justify-between py-1.5 text-sm hover:text-brand-700"><span>Out of stock</span><span class="font-bold text-red-700">{{ $summary['out_of_stock'] }}</span></a>
        </x-admin.form-section>

        <x-admin.form-section title="Top searches" icon="search">
            @forelse ($summary['top_searches'] as $row)
                <a href="{{ route('shop', ['q' => $row['term']]) }}" target="_blank" class="flex justify-between gap-2 py-1 text-sm hover:text-brand-700"><span class="truncate">{{ $row['term'] }}</span><span class="text-muted">{{ $row['searches'] }}×</span></a>
            @empty
                <p class="text-sm text-muted">No searches yet.</p>
            @endforelse
        </x-admin.form-section>

        <x-admin.form-section title="Searches with no results" icon="x-circle" description="Parts customers want that you may not list.">
            @forelse ($summary['zero_result_searches'] as $row)
                <div class="flex justify-between gap-2 py-1 text-sm"><span class="truncate font-mono">{{ $row['term'] }}</span><span class="text-muted">{{ $row['zero_result_searches'] }}×</span></div>
            @empty
                <p class="text-sm text-muted">None — every search found something.</p>
            @endforelse
        </x-admin.form-section>
    </div>

    <x-admin.form-section title="New customers" icon="user" class="mt-6">
        @forelse ($summary['recent_customers'] as $customer)
            <div class="flex flex-wrap justify-between gap-2 border-b border-line py-2 text-sm last:border-0">
                <span class="font-semibold">{{ $customer['name'] }}</span>
                <span class="text-muted">{{ $customer['email'] }} · {{ \Illuminate\Support\Carbon::parse($customer['created_at'])->format('j M Y') }}</span>
            </div>
        @empty
            <p class="text-sm text-muted">No new customers in this period.</p>
        @endforelse
    </x-admin.form-section>
</x-layouts.admin>
