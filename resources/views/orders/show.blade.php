{{-- Customer view of one order: used by the account area and by guests' secure link ($token). --}}
@php
    $isGuestView = $token !== null;
    $routes = $isGuestView
        ? ['pay' => route('orders.track.pay', [$order, $token]), 'invoice' => route('orders.track.invoice', [$order, $token]), 'reorder' => route('orders.track.reorder', [$order, $token])]
        : ['pay' => route('account.orders.pay', $order), 'invoice' => route('account.orders.invoice', $order), 'reorder' => route('account.orders.reorder', $order)];
    $breadcrumbs = $isGuestView ? [['label' => 'Order '.$order->number]] : [['label' => 'My orders', 'url' => route('account.orders.index')], ['label' => $order->number]];
    $steps = App\Enums\OrderStatus::progressSteps();
    $currentStep = array_search($order->status, $steps, true);
    $shipping = $order->shippingAddress;
    $billing = $order->billingAddress;
@endphp

<x-layouts.store :title="'Order '.$order->number" description="Your order details." robots="noindex, nofollow">
    <x-store.page-hero :title="'Order '.$order->number" :breadcrumbs="$breadcrumbs" eyebrow="Order details" />

    @if ($trackPurchase ?? false)
        <x-analytics.event name="purchase" :params="array_filter([
            'transaction_id' => $order->number,
            'currency' => $order->currency,
            'value' => (float) $order->grand_total,
            'shipping' => (float) $order->shipping_total,
            'tax' => (float) $order->tax_total,
            'coupon' => $order->coupon_code,
            'items' => $order->items->map(fn ($item) => ['item_id' => $item->sku, 'item_name' => $item->product_name, 'price' => (float) $item->unit_price, 'quantity' => $item->quantity])->all(),
        ], fn ($value) => $value !== null)" />
    @endif

    <div class="bg-surface">
        <div class="mx-auto max-w-5xl space-y-5 px-4 py-6 sm:px-6 sm:py-10 lg:px-8">
            @if (session('status'))
                <x-ui.alert type="success">{{ session('status') }}</x-ui.alert>
            @endif
            @if (session('error'))
                <x-ui.alert type="error">{{ session('error') }}</x-ui.alert>
            @endif

            <div class="flex flex-col gap-4 rounded-2xl border border-line bg-white p-5 shadow-card sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.badge :color="$order->status->badgeColor()" dot>{{ $order->status->label() }}</x-ui.badge>
                        <x-ui.badge :color="$order->payment_status->badgeColor()">Payment: {{ $order->payment_status->label() }}</x-ui.badge>
                    </div>
                    <p class="mt-2 text-sm text-muted">Placed {{ $order->placed_at?->format('j M Y, g:i a') }} · {{ $order->items->sum('quantity') }} items</p>
                    <p class="mt-1 text-2xl font-semibold text-ink-900">{{ $order->money($order->grand_total) }}</p>
                </div>
                <div class="flex flex-col gap-2 sm:items-end">
                    @if ($order->canBePaid())
                        <form method="POST" action="{{ $routes['pay'] }}">
                            @csrf
                            <x-ui.button type="submit" variant="accent" icon="shield-check" class="w-full sm:w-auto">Pay {{ $order->money($order->grand_total) }} now</x-ui.button>
                        </form>
                        <p class="text-xs text-amber-700">Items reserved until {{ $order->reservation_expires_at?->format('g:i a, j M') }}</p>
                    @endif
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button :href="$routes['invoice']" variant="secondary" size="sm">{{ $order->payment_status->isPaid() ? 'Download receipt' : 'Download invoice' }}</x-ui.button>
                        <form method="POST" action="{{ $routes['reorder'] }}">
                            @csrf
                            <x-ui.button type="submit" variant="secondary" size="sm" icon="arrow-path">Buy again</x-ui.button>
                        </form>
                    </div>
                </div>
            </div>

            @if ($currentStep !== false)
                <ol class="grid grid-cols-5 gap-2 rounded-2xl border border-line bg-white p-4 shadow-card sm:p-5" aria-label="Order progress">
                    @foreach ($steps as $index => $step)
                        <li class="min-w-0">
                            <span @class(['block h-1.5 rounded-full', 'bg-brand-600' => $index <= $currentStep, 'bg-slate-200' => $index > $currentStep])></span>
                            <span @class(['mt-1.5 block text-[11px] leading-tight font-semibold sm:text-xs', 'text-brand-700' => $index === $currentStep, 'text-muted' => $index !== $currentStep])>{{ $step->label() }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif

            @foreach ($order->shipments as $shipment)
                @php
                    $shipSteps = App\Enums\ShipmentStatus::progressSteps();
                    $shipIndex = array_search($shipment->status, $shipSteps, true);
                @endphp
                <section class="rounded-2xl border border-line bg-white p-5 shadow-card sm:p-6" aria-label="Delivery tracking">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="font-semibold text-ink-900">Delivery tracking</h2>
                            <p class="mt-1 text-sm text-muted">{{ $shipment->carrierName() }} · Waybill <span class="font-mono font-semibold text-ink-900">{{ $shipment->waybill_number }}</span></p>
                            @if ($shipment->estimated_delivery_date)
                                <p class="text-sm text-muted">Estimated delivery: {{ $shipment->estimated_delivery_date->format('j M Y') }}</p>
                            @endif
                        </div>
                        <x-ui.badge :color="$shipment->status->badgeColor()" dot>{{ $shipment->status->label() }}</x-ui.badge>
                    </div>
                    @if ($shipIndex !== false)
                        <ol class="mt-4 grid grid-cols-5 gap-2" aria-label="Delivery progress">
                            @foreach ($shipSteps as $index => $step)
                                <li class="min-w-0">
                                    <span @class(['block h-1.5 rounded-full', 'bg-emerald-500' => $index <= $shipIndex, 'bg-slate-200' => $index > $shipIndex])></span>
                                    <span @class(['mt-1.5 block text-[11px] leading-tight font-semibold sm:text-xs', 'text-emerald-700' => $index === $shipIndex, 'text-muted' => $index !== $shipIndex])>{{ $step->label() }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                    @if ($shipment->tracking_url)
                        <a href="{{ $shipment->tracking_url }}" target="_blank" rel="noopener" class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:underline">Track on the carrier's website <x-icon name="chevron-right" class="size-4" /></a>
                    @endif
                    @if ($shipment->trackingEvents->isNotEmpty())
                        <ol class="mt-4 space-y-2 border-t border-line pt-4 text-sm">
                            @foreach ($shipment->trackingEvents as $event)
                                <li class="flex gap-3">
                                    <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $loop->first ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                                    <span class="min-w-0">
                                        <span class="font-semibold text-ink-900">{{ $event->status->label() }}</span>
                                        <span class="text-muted">· {{ $event->occurred_at?->format('j M Y, g:i a') }}{{ $event->location ? ' · '.$event->location : '' }}</span>
                                        @if ($event->description)<span class="block break-words text-muted">{{ $event->description }}</span>@endif
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            @endforeach

            <div class="grid gap-5 lg:grid-cols-[1fr_20rem]">
                <section class="min-w-0 rounded-2xl border border-line bg-white p-5 shadow-card sm:p-6" aria-label="Items">
                    <h2 class="font-semibold text-ink-900">Items</h2>
                    <ul class="mt-4 divide-y divide-line">
                        @foreach ($order->items as $item)
                            <li class="flex gap-3 py-3 first:pt-0">
                                <span class="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-surface ring-1 ring-line">
                                    @if ($item->image_url)
                                        <img src="{{ str_starts_with($item->image_url, 'http') ? $item->image_url : asset($item->image_url) }}" alt="" class="size-full object-contain p-1" loading="lazy">
                                    @else
                                        <x-icon name="cpu" class="size-6 text-muted" />
                                    @endif
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="line-clamp-2 text-sm font-semibold text-ink-900">{{ $item->product_name }}</span>
                                    <span class="block font-mono text-xs text-muted">SKU {{ $item->sku }}</span>
                                    <span class="block text-xs text-muted">{{ $item->quantity }} × {{ $order->money($item->unit_price) }}</span>
                                </span>
                                <span class="shrink-0 text-sm font-semibold">{{ $order->money($item->line_total) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="mt-4 space-y-2 border-t border-line pt-4 text-sm">
                        <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd>{{ $order->money($order->subtotal) }}</dd></div>
                        @if ((float) $order->discount_total > 0)
                            <div class="flex justify-between"><dt class="text-muted">Discount {{ $order->coupon_code ? "({$order->coupon_code})" : '' }}</dt><dd class="text-emerald-600">−{{ $order->money($order->discount_total) }}</dd></div>
                        @endif
                        <div class="flex justify-between"><dt class="text-muted">Delivery{{ $order->shipping_is_estimate ? ' (estimate)' : '' }}</dt><dd>{{ (float) $order->shipping_total > 0 ? $order->money($order->shipping_total) : 'Free' }}</dd></div>
                        @if ((float) $order->tax_total > 0)
                            <div class="flex justify-between"><dt class="text-muted">{{ config('store.checkout.tax_label') }}</dt><dd>{{ $order->money($order->tax_total) }}</dd></div>
                        @endif
                        <div class="flex justify-between border-t border-line pt-2 text-base font-semibold"><dt>Total</dt><dd>{{ $order->money($order->grand_total) }}</dd></div>
                        @if ((float) $order->refunded_total > 0)
                            <div class="flex justify-between text-muted"><dt>Refunded</dt><dd>−{{ $order->money($order->refunded_total) }}</dd></div>
                        @endif
                    </dl>
                </section>

                <div class="space-y-5">
                    <section class="rounded-2xl border border-line bg-white p-5 text-sm shadow-card">
                        <h2 class="font-semibold text-ink-900">Delivery</h2>
                        <p class="mt-2 font-semibold">{{ $order->shipping_method_name }}</p>
                        @if ($order->shipping_delivery_estimate)
                            <p class="text-muted">{{ $order->shipping_delivery_estimate }}</p>
                        @endif
                        @if ($shipping)
                            <address class="mt-3 break-words text-muted not-italic">
                                {{ $shipping->recipient_name }}<br>
                                @foreach ($shipping->lines() as $line){{ $line }}<br>@endforeach
                                {{ $shipping->phone }}
                            </address>
                        @endif
                        @if ($order->delivery_instructions)
                            <p class="mt-3 rounded-lg bg-surface p-2.5 text-muted">“{{ $order->delivery_instructions }}”</p>
                        @endif
                    </section>
                    @if ($billing)
                        <section class="rounded-2xl border border-line bg-white p-5 text-sm shadow-card">
                            <h2 class="font-semibold text-ink-900">Billing</h2>
                            <address class="mt-2 break-words text-muted not-italic">
                                @foreach ($billing->lines() as $line){{ $line }}<br>@endforeach
                            </address>
                            <p class="mt-2 break-words text-muted">{{ $order->email }}</p>
                        </section>
                    @endif
                </div>
            </div>

            @if ($order->notes->isNotEmpty() || $order->statusHistory->isNotEmpty())
                <section class="rounded-2xl border border-line bg-white p-5 shadow-card sm:p-6">
                    <h2 class="font-semibold text-ink-900">Updates</h2>
                    <ul class="mt-4 space-y-3 text-sm">
                        @foreach ($order->notes as $note)
                            <li class="rounded-xl bg-brand-50 p-3 text-brand-900"><span class="block text-xs text-brand-700">{{ $note->created_at->format('j M Y, g:i a') }} · Message from the store</span>{{ $note->body }}</li>
                        @endforeach
                        @foreach ($order->statusHistory as $history)
                            <li class="flex gap-3">
                                <span class="mt-1.5 size-2 shrink-0 rounded-full bg-brand-500"></span>
                                <span><span class="font-semibold text-ink-900">{{ $history->to_status->label() }}</span> <span class="text-muted">· {{ $history->created_at->format('j M Y, g:i a') }}</span></span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <p class="text-center text-sm text-muted">Questions about this order? <a href="{{ route('pages.contact') }}" class="font-semibold text-brand-700 hover:underline">Contact us</a> and quote {{ $order->number }}.</p>
        </div>
    </div>
</x-layouts.store>
