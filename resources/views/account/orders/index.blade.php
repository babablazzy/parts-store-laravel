<x-layouts.account title="My orders" :breadcrumbs="[['label' => 'Orders']]">
    @if ($orders->isEmpty())
        <x-ui.empty-state icon="cube" title="No orders yet" description="When you place an order it will appear here so you can track it.">
            <x-ui.button :href="route('shop')">Start shopping</x-ui.button>
        </x-ui.empty-state>
    @else
        <ul class="space-y-3">
            @foreach ($orders as $order)
                <li>
                    <a href="{{ route('account.orders.show', $order) }}" class="flex flex-col gap-3 rounded-2xl border border-line bg-white p-4 shadow-card transition hover:border-brand-300 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                        <span class="min-w-0">
                            <span class="block font-mono text-sm font-semibold text-ink-900">{{ $order->number }}</span>
                            <span class="block text-sm text-muted">{{ $order->placed_at?->format('j M Y') }} · {{ $order->items_count }} {{ str('line')->plural($order->items_count) }}</span>
                        </span>
                        <span class="flex flex-wrap items-center gap-2 sm:justify-end">
                            <x-ui.badge :color="$order->status->badgeColor()" dot>{{ $order->status->label() }}</x-ui.badge>
                            @unless ($order->payment_status->isPaid())
                                <x-ui.badge :color="$order->payment_status->badgeColor()">{{ $order->payment_status->label() }}</x-ui.badge>
                            @endunless
                            <span class="font-semibold text-ink-900">{{ $order->money($order->grand_total) }}</span>
                            <x-icon name="chevron-right" class="hidden size-4 text-muted sm:block" />
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $orders->links() }}</div>
    @endif
</x-layouts.account>
