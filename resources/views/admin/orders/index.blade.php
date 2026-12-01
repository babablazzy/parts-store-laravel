<x-layouts.admin title="Orders" subtitle="Search, filter and manage customer orders.">
    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('admin.orders.index') }}" @class(['rounded-full px-3.5 py-1.5 text-sm font-semibold', 'bg-ink-900 text-white' => empty($filters['status']), 'bg-white text-muted ring-1 ring-line' => ! empty($filters['status'])])>All</a>
        @foreach (App\Enums\OrderStatus::cases() as $status)
            <a href="{{ route('admin.orders.index', ['status' => $status->value]) }}" @class(['rounded-full px-3.5 py-1.5 text-sm font-semibold whitespace-nowrap', 'bg-ink-900 text-white' => ($filters['status'] ?? null) === $status->value, 'bg-white text-muted ring-1 ring-line' => ($filters['status'] ?? null) !== $status->value])>
                {{ $status->label() }} <span class="opacity-60">{{ $counts[$status->value] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" class="mb-5 grid gap-3 rounded-2xl border border-line bg-white p-4 shadow-card sm:grid-cols-2 lg:grid-cols-[1fr_11rem_10rem_10rem_auto]">
        @if (! empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <div>
            <label for="q" class="sr-only">Search</label>
            <input id="q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Order number, email, name or phone" class="h-10 w-full rounded-xl border border-line px-3 text-sm focus:border-brand-400 focus:outline-none">
        </div>
        <div>
            <label for="payment_status" class="sr-only">Payment status</label>
            <select id="payment_status" name="payment_status" class="h-10 w-full rounded-xl border border-line px-3 text-sm">
                <option value="">Any payment</option>
                @foreach (App\Enums\PaymentStatus::options() as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['payment_status'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div><label for="from" class="sr-only">From</label><input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="h-10 w-full rounded-xl border border-line px-3 text-sm"></div>
        <div><label for="to" class="sr-only">To</label><input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="h-10 w-full rounded-xl border border-line px-3 text-sm"></div>
        <x-ui.button type="submit" size="sm" class="h-10" icon="filter">Filter</x-ui.button>
    </form>

    @if ($orders->isEmpty())
        <x-ui.empty-state icon="cart" title="No orders found" description="Orders appear here as soon as customers check out." />
    @else
        <div class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
            <ul class="divide-y divide-line">
                @foreach ($orders as $order)
                    <li>
                        <a href="{{ route('admin.orders.show', $order) }}" class="grid gap-2 px-5 py-3.5 hover:bg-brand-50/40 sm:grid-cols-[10rem_1fr_auto] sm:items-center sm:gap-4">
                            <span>
                                <span class="block font-mono text-sm font-bold text-ink-900">{{ $order->number }}</span>
                                <span class="block text-xs text-muted">{{ $order->placed_at?->format('j M Y, H:i') }}</span>
                            </span>
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold text-ink-800">{{ $order->customer_name }} @if ($order->isGuest())<span class="text-xs font-normal text-muted">(guest)</span>@endif</span>
                                <span class="block truncate text-xs text-muted">{{ $order->email }} · {{ $order->items_count }} {{ str('line')->plural($order->items_count) }}</span>
                            </span>
                            <span class="flex flex-wrap items-center gap-2 sm:justify-end">
                                <x-ui.badge :color="$order->status->badgeColor()" dot>{{ $order->status->label() }}</x-ui.badge>
                                <x-ui.badge :color="$order->payment_status->badgeColor()">{{ $order->payment_status->label() }}</x-ui.badge>
                                <span class="w-28 text-right text-sm font-bold text-ink-900">{{ $order->money($order->grand_total) }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
        <x-ui.pagination :paginator="$orders" />
    @endif
</x-layouts.admin>
