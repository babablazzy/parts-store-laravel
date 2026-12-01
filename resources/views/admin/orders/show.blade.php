@php
    $user = auth()->user();
    $canManage = $user->can('manage-orders');
    $canRefund = $user->can('process-refunds') && bccomp($refundable, '0', 2) > 0;
    $transitions = collect($order->status->allowedTransitions())->reject(fn ($status) => $status === App\Enums\OrderStatus::Confirmed && ! $order->payment_status->isPaid());
@endphp

<x-layouts.admin :title="'Order '.$order->number" :subtitle="$order->customer_name.' · '.$order->placed_at?->format('j M Y, H:i')"
    :breadcrumbs="[['label' => 'Orders', 'url' => route('admin.orders.index')], ['label' => $order->number]]">
    <x-slot:actions>
        <x-ui.button :href="route('admin.orders.invoice', $order)" variant="secondary">{{ $order->payment_status->isPaid() ? 'Receipt PDF' : 'Invoice PDF' }}</x-ui.button>
    </x-slot:actions>

    @if ($errors->any())
        <x-ui.alert type="error" class="mb-5">{{ $errors->first() }}</x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_24rem]">
        <div class="min-w-0 space-y-6">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge :color="$order->status->badgeColor()" dot>{{ $order->status->label() }}</x-ui.badge>
                <x-ui.badge :color="$order->payment_status->badgeColor()">Payment: {{ $order->payment_status->label() }}</x-ui.badge>
                @if ($order->stock_deducted)<x-ui.badge color="slate">Stock deducted</x-ui.badge>@endif
                @if ($order->isAwaitingPayment() && $order->reservation_expires_at)
                    <x-ui.badge color="amber">Reserved until {{ $order->reservation_expires_at->format('j M, H:i') }}</x-ui.badge>
                @endif
            </div>

            @include('admin.orders.partials.fulfilment')

            <x-admin.form-section title="Items" icon="cube">
                <ul class="divide-y divide-line">
                    @foreach ($order->items as $item)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0">
                            <span class="min-w-0">
                                @if ($item->product)
                                    <a href="{{ route('admin.products.show', $item->product_id) }}" class="font-semibold text-ink-900 hover:text-brand-700">{{ $item->product_name }}</a>
                                @else
                                    <span class="font-semibold text-ink-900">{{ $item->product_name }}</span> <span class="text-xs text-muted">(product deleted)</span>
                                @endif
                                <span class="block font-mono text-xs text-muted">SKU {{ $item->sku }}{{ $item->mpn ? ' · MPN '.$item->mpn : '' }}</span>
                            </span>
                            <span class="text-sm text-muted">{{ $item->quantity }} × {{ $order->money($item->unit_price) }}</span>
                            <span class="w-28 text-right font-semibold">{{ $order->money($item->line_total) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-4 ml-auto max-w-xs space-y-1.5 border-t border-line pt-4 text-sm">
                    <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd>{{ $order->money($order->subtotal) }}</dd></div>
                    @if ((float) $order->discount_total > 0)
                        <div class="flex justify-between"><dt class="text-muted">Discount ({{ $order->coupon_code }})</dt><dd class="text-emerald-600">−{{ $order->money($order->discount_total) }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-muted">Delivery</dt><dd>{{ $order->money($order->shipping_total) }}</dd></div>
                    @if ((float) $order->tax_total > 0)
                        <div class="flex justify-between"><dt class="text-muted">Tax</dt><dd>{{ $order->money($order->tax_total) }}</dd></div>
                    @endif
                    <div class="flex justify-between border-t border-line pt-1.5 font-bold"><dt>Total</dt><dd>{{ $order->money($order->grand_total) }}</dd></div>
                    @if ((float) $order->refunded_total > 0)
                        <div class="flex justify-between text-red-600"><dt>Refunded</dt><dd>−{{ $order->money($order->refunded_total) }}</dd></div>
                    @endif
                </dl>
            </x-admin.form-section>

            <div class="grid gap-6 md:grid-cols-2">
                <x-admin.form-section title="Customer" icon="user">
                    <p class="text-sm font-semibold">{{ $order->customer_name }}</p>
                    <p class="text-sm break-words text-muted">{{ $order->email }}<br>{{ $order->phone }}</p>
                    <p class="mt-2 text-xs text-muted">{{ $order->user ? 'Customer account #'.$order->user->id : 'Guest checkout' }}</p>
                </x-admin.form-section>
                <x-admin.form-section title="Delivery" icon="truck">
                    <p class="text-sm font-semibold">{{ $order->shipping_method_name }} <span class="font-normal text-muted">{{ $order->shipping_delivery_estimate }}</span></p>
                    @if ($order->shippingAddress)
                        <address class="mt-1 text-sm break-words text-muted not-italic">
                            {{ $order->shippingAddress->recipient_name }} · {{ $order->shippingAddress->phone }}<br>
                            @foreach ($order->shippingAddress->lines() as $line){{ $line }}<br>@endforeach
                        </address>
                    @endif
                    @if ($order->delivery_instructions)
                        <p class="mt-2 rounded-lg bg-amber-50 p-2 text-sm text-amber-900">{{ $order->delivery_instructions }}</p>
                    @endif
                    <p class="mt-2 text-xs text-muted">Weight {{ rtrim(rtrim((string) $order->total_weight, '0'), '.') ?: '0' }} kg</p>
                </x-admin.form-section>
            </div>

            <x-admin.form-section title="Payments" icon="shield-check">
                @forelse ($order->payments as $payment)
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line py-2.5 text-sm last:border-0">
                        <span class="min-w-0">
                            <span class="font-mono text-xs">{{ $payment->reference }}</span>
                            <span class="block text-xs text-muted">{{ ucfirst($payment->gateway) }}{{ $payment->payment_type ? ' · '.$payment->payment_type : '' }}{{ $payment->gateway_transaction_id ? ' · tx '.$payment->gateway_transaction_id : '' }} · {{ $payment->created_at->format('j M, H:i') }}</span>
                            @if ($payment->failure_reason)<span class="block text-xs text-red-600">{{ $payment->failure_reason }}</span>@endif
                        </span>
                        <span class="flex items-center gap-2"><x-ui.badge :color="$payment->status->badgeColor()">{{ $payment->status->label() }}</x-ui.badge> <span class="font-semibold">{{ $order->money($payment->amount) }}</span></span>
                    </div>
                    @foreach ($payment->refunds as $refund)
                        <p class="py-1 pl-4 text-xs text-muted">↳ Refund {{ $order->money($refund->amount) }} ({{ $refund->method }}, {{ $refund->status }}) by {{ $refund->user?->name ?? 'system' }} — {{ $refund->reason }}</p>
                    @endforeach
                @empty
                    <p class="text-sm text-muted">No payment attempts yet.</p>
                @endforelse
            </x-admin.form-section>

            <x-admin.form-section title="History" icon="clock">
                <ul class="space-y-2.5 text-sm">
                    @foreach ($order->statusHistory as $history)
                        <li class="flex gap-3">
                            <span class="mt-1.5 size-2 shrink-0 rounded-full bg-brand-500"></span>
                            <span>
                                <span class="font-semibold">{{ $history->from_status ? $history->from_status->label().' → ' : '' }}{{ $history->to_status->label() }}</span>
                                <span class="text-muted">· {{ $history->created_at->format('j M Y, H:i') }} · {{ $history->user?->name ?? 'System' }}</span>
                                @if ($history->note)<span class="block text-muted">{{ $history->note }}</span>@endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            </x-admin.form-section>
        </div>

        <aside class="space-y-6">
            @if ($canManage && $transitions->isNotEmpty())
                <x-admin.form-section title="Update status" icon="arrow-path">
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="space-y-3">
                        @csrf
                        <x-ui.select name="status" label="New status" :options="$transitions->mapWithKeys(fn ($status) => [$status->value => $status->label()])->all()" required />
                        <x-ui.textarea name="note" label="Internal note (optional)" rows="2" maxlength="500" />
                        <x-ui.textarea name="customer_message" label="Message to customer (optional)" rows="2" maxlength="500" />
                        <input type="hidden" name="notify_customer" value="0">
                        <x-ui.checkbox name="notify_customer" label="Email the customer" checked />
                        <p class="text-xs text-muted">Cancelling releases reserved stock, or returns deducted stock. Refunds are separate.</p>
                        <x-ui.button type="submit" class="w-full">Update status</x-ui.button>
                    </form>
                </x-admin.form-section>
            @endif

            @if ($canRefund)
                <x-admin.form-section title="Refund" icon="arrow-path" :description="'Up to '.$order->money($refundable).' can be refunded.'">
                    <form method="POST" action="{{ route('admin.orders.refunds.store', $order) }}" class="space-y-3">
                        @csrf
                        <x-ui.input name="amount" type="number" step="0.01" min="0.01" :max="$refundable" label="Amount" :value="$refundable" required />
                        <x-ui.select name="method" label="Method" :options="['gateway' => 'Refund through Flutterwave', 'manual' => 'Already paid back manually']" required />
                        <x-ui.textarea name="reason" label="Reason" rows="2" required maxlength="500" />
                        <x-ui.checkbox name="confirm" label="I have checked the amount" />
                        <x-ui.button type="submit" variant="danger" class="w-full">Record refund</x-ui.button>
                    </form>
                </x-admin.form-section>
            @endif

            <x-admin.form-section title="Notes" icon="chat">
                @if ($canManage)
                    <form method="POST" action="{{ route('admin.orders.notes.store', $order) }}" class="space-y-3">
                        @csrf
                        <x-ui.textarea name="body" label="Add a note" rows="2" required maxlength="2000" />
                        <input type="hidden" name="is_customer_visible" value="0">
                        <x-ui.checkbox name="is_customer_visible" label="Show this note to the customer" />
                        <x-ui.button type="submit" size="sm" variant="secondary">Add note</x-ui.button>
                    </form>
                @endif
                <ul class="mt-4 space-y-3 text-sm">
                    @forelse ($order->notes as $note)
                        <li @class(['rounded-xl p-3', 'bg-brand-50' => $note->is_customer_visible, 'bg-surface' => ! $note->is_customer_visible])>
                            <span class="block text-xs text-muted">{{ $note->user?->name ?? 'System' }} · {{ $note->created_at->format('j M, H:i') }} · {{ $note->is_customer_visible ? 'Visible to customer' : 'Internal' }}</span>
                            <span class="whitespace-pre-line">{{ $note->body }}</span>
                        </li>
                    @empty
                        <li class="text-muted">No notes yet.</li>
                    @endforelse
                </ul>
            </x-admin.form-section>
        </aside>
    </div>
</x-layouts.admin>
