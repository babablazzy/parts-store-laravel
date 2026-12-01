@php
    $customer = $conversation->customer;
    $config = [
        'conversationId' => $conversation->id,
        'messages' => $messages,
        'role' => 'staff',
        'readByOther' => $readByCustomer,
        'supportOnline' => true,
        'maxKb' => (int) config('store.chat.max_attachment_kb'),
        'endpoints' => [
            'messages' => route('support.messages.index', $conversation),
            'send' => route('support.messages.store', $conversation),
            'read' => route('support.messages.read', $conversation),
        ],
    ];
@endphp

<x-layouts.admin :title="$conversation->subject ?: 'Conversation #'.$conversation->id" :subtitle="$customer->name"
    :breadcrumbs="[['label' => 'Support inbox', 'url' => route('admin.support.index')], ['label' => '#'.$conversation->id]]">
    <div x-data="{ beat() { fetch(@js(route('admin.support.heartbeat')), { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' } }).catch(() => {}) } }"
        x-init="setInterval(() => beat(), 60000)"></div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_20rem]">
        <x-support.chat-window :config="$config" class="h-[calc(100dvh-14rem)] min-h-[30rem]" placeholder="Reply to {{ $customer->first_name ?: $customer->name }}…">
            <x-slot:header>
                <h2 class="flex items-center gap-2 truncate font-bold text-ink-900">
                    {{ $customer->name }}
                    <x-ui.badge :color="$conversation->status->badgeColor()">{{ $conversation->status->label() }}</x-ui.badge>
                </h2>
            </x-slot:header>
        </x-support.chat-window>

        <aside class="space-y-5">
            <x-admin.form-section title="Conversation" icon="chat">
                <form method="POST" action="{{ route('admin.support.status', $conversation) }}">
                    @csrf
                    @if ($conversation->status->value === 'open')
                        <input type="hidden" name="status" value="resolved">
                        <x-ui.button type="submit" variant="secondary" class="w-full" icon="check-circle">Mark resolved</x-ui.button>
                    @else
                        <input type="hidden" name="status" value="open">
                        <x-ui.button type="submit" variant="secondary" class="w-full" icon="arrow-path">Reopen</x-ui.button>
                    @endif
                </form>

            </x-admin.form-section>

            <x-admin.form-section title="Customer" icon="user">
                <p class="text-sm font-semibold">{{ $customer->name }}</p>
                <p class="text-sm break-words text-muted">{{ $customer->email }}@if ($customer->phone)<br>{{ $customer->phone }}@endif</p>
                <p class="mt-1 text-xs text-muted">Customer since {{ $customer->created_at->format('M Y') }}{{ $customer->country_code ? ' · '.config("countries.list.{$customer->country_code}") : '' }}</p>
            </x-admin.form-section>

            @can('view-orders')
                <x-admin.form-section title="Recent orders" icon="cart">
                    @forelse ($orders as $order)
                        <a href="{{ route('admin.orders.show', $order) }}" class="flex items-center justify-between gap-2 border-b border-line py-2 text-sm last:border-0 hover:text-brand-700">
                            <span><span class="font-mono font-semibold">{{ $order->number }}</span><span class="block text-xs text-muted">{{ $order->placed_at?->format('j M Y') }} · {{ $order->status->label() }}</span></span>
                            <span class="font-semibold">{{ $order->money($order->grand_total) }}</span>
                        </a>
                    @empty
                        <p class="text-sm text-muted">No orders yet.</p>
                    @endforelse
                </x-admin.form-section>
            @endcan
        </aside>
    </div>
</x-layouts.admin>
