<x-layouts.admin title="Customers" :subtitle="number_format($total).' registered '.str('customer')->plural($total).'. Guest orders are under Orders.'">
    <form method="GET" class="mb-5 flex flex-wrap items-center gap-2">
        @foreach (['' => 'All', 'active' => 'Active', 'inactive' => 'Deactivated'] as $value => $label)
            <a href="{{ route('admin.customers.index', array_filter(['status' => $value, 'q' => $filters['q']])) }}"
                @class(['rounded-full px-3.5 py-1.5 text-sm font-semibold', 'bg-ink-900 text-white' => ($filters['status'] ?? '') === $value, 'bg-white text-muted ring-1 ring-line' => ($filters['status'] ?? '') !== $value])>{{ $label }}</a>
        @endforeach
        @if (! empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <label for="customer-search" class="sr-only">Search customers</label>
        <input id="customer-search" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Name, email or phone" class="ml-auto h-9 rounded-xl border border-line bg-white px-3 text-sm focus:border-brand-400 focus:outline-none">
    </form>

    @if ($customers->isEmpty())
        <x-ui.empty-state icon="user" title="No customers found" />
    @else
        <div class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
            <ul class="divide-y divide-line">
                @foreach ($customers as $customer)
                    <li>
                        <a href="{{ route('admin.customers.show', $customer) }}" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 hover:bg-brand-50/40">
                            <span class="flex min-w-0 items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-md border border-line bg-surface text-sm font-semibold text-ink-700">{{ str($customer->name)->substr(0, 1)->upper() }}</span>
                                <span class="min-w-0">
                                    <span class="block truncate font-semibold text-ink-900">{{ $customer->name }}</span>
                                    <span class="block truncate text-xs text-muted">{{ $customer->email }} · joined {{ $customer->created_at->format('j M Y') }}</span>
                                </span>
                            </span>
                            <span class="flex items-center gap-3 text-sm">
                                @unless ($customer->is_active)<x-ui.badge color="red">Deactivated</x-ui.badge>@endunless
                                <span class="text-muted">{{ $customer->orders_count }} {{ str('order')->plural($customer->orders_count) }}</span>
                                <span class="w-28 text-right font-semibold">{{ App\Support\Money::format($customer->paid_total ?? 0, 'NGN') }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
        <x-ui.pagination :paginator="$customers" />
    @endif
</x-layouts.admin>
