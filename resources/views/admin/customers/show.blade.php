<x-layouts.admin :title="$customer->name" :subtitle="$customer->email"
    :breadcrumbs="[['label' => 'Customers', 'url' => route('admin.customers.index')], ['label' => $customer->name]]">
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_22rem]">
        <div class="min-w-0 space-y-6">
            <x-admin.form-section title="Orders" icon="cart" :description="$customer->orders_count.' in total'">
                @forelse ($orders as $order)
                    <a href="{{ route('admin.orders.show', $order) }}" class="flex flex-wrap items-center justify-between gap-2 border-b border-line py-2.5 text-sm last:border-0 hover:text-brand-700">
                        <span><span class="font-mono font-semibold">{{ $order->number }}</span><span class="block text-xs text-muted">{{ $order->placed_at?->format('j M Y') }}</span></span>
                        <span class="flex items-center gap-2">
                            <x-ui.badge :color="$order->status->badgeColor()">{{ $order->status->label() }}</x-ui.badge>
                            <x-ui.badge :color="$order->payment_status->badgeColor()">{{ $order->payment_status->label() }}</x-ui.badge>
                            <span class="w-24 text-right font-semibold">{{ $order->money($order->grand_total) }}</span>
                        </span>
                    </a>
                @empty
                    <p class="text-sm text-muted">No orders yet.</p>
                @endforelse
            </x-admin.form-section>

            <x-admin.form-section title="Addresses" icon="map-pin">
                @forelse ($customer->addresses as $address)
                    <div class="border-b border-line py-2.5 text-sm last:border-0">
                        <p class="font-semibold">{{ $address->label }} @if ($address->is_default_shipping)<x-ui.badge color="brand">Default delivery</x-ui.badge>@endif</p>
                        <p class="break-words text-muted">{{ $address->recipient_name }} · {{ $address->phone }}<br>{{ $address->street_address }}, {{ $address->city }}, {{ $address->state }}, {{ config("countries.list.{$address->country_code}", $address->country_code) }}</p>
                    </div>
                @empty
                    <p class="text-sm text-muted">No saved addresses.</p>
                @endforelse
            </x-admin.form-section>

            @if ($conversations->isNotEmpty())
                <x-admin.form-section title="Support conversations" icon="chat">
                    @foreach ($conversations as $conversation)
                        <a href="{{ route('admin.support.show', $conversation) }}" class="flex justify-between gap-2 border-b border-line py-2 text-sm last:border-0 hover:text-brand-700">
                            <span>{{ $conversation->subject ?: 'Conversation #'.$conversation->id }}</span>
                            <x-ui.badge :color="$conversation->status->badgeColor()">{{ $conversation->status->label() }}</x-ui.badge>
                        </a>
                    @endforeach
                </x-admin.form-section>
            @endif
        </div>

        <aside class="space-y-6">
            <x-admin.form-section title="Account" icon="user">
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-2"><dt class="text-muted">Phone</dt><dd>{{ $customer->phone ?: '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-muted">Country</dt><dd>{{ $customer->country_code ? config("countries.list.{$customer->country_code}") : '—' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-muted">Joined</dt><dd>{{ $customer->created_at->format('j M Y') }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-muted">Last sign-in</dt><dd>{{ $customer->last_login_at?->diffForHumans() ?? 'Never' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-muted">Email verified</dt><dd>{{ $customer->email_verified_at ? 'Yes' : 'No' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-muted">Sign-in method</dt><dd>{{ $customer->google_id ? 'Google' : 'Email and password' }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-muted">Wishlists</dt><dd>{{ $customer->wishlists_count }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-muted">Status</dt><dd>@if ($customer->is_active)<x-ui.badge color="green">Active</x-ui.badge>@else<x-ui.badge color="red">Deactivated</x-ui.badge>@endif</dd></div>
                </dl>

                <div class="mt-5 space-y-2 border-t border-line pt-4">
                    @if ($customer->is_active && $customer->password)
                        <form method="POST" action="{{ route('admin.customers.password-reset', $customer) }}">
                            @csrf
                            <x-ui.button type="submit" variant="secondary" size="sm" class="w-full" icon="mail">Email a password reset link</x-ui.button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.customers.status', $customer) }}" x-data="{ sure: false }">
                        @csrf
                        <input type="hidden" name="active" value="{{ $customer->is_active ? 0 : 1 }}">
                        @if ($customer->is_active)
                            <label class="flex items-center gap-2 text-xs text-red-900"><input type="checkbox" x-model="sure" class="accent-red-600"> Sign them out and block sign-in</label>
                            <x-ui.button type="submit" variant="danger" size="sm" class="mt-2 w-full" x-bind:disabled="! sure">Deactivate account</x-ui.button>
                        @else
                            <x-ui.button type="submit" size="sm" class="w-full">Reactivate account</x-ui.button>
                        @endif
                    </form>
                </div>
            </x-admin.form-section>
        </aside>
    </div>
</x-layouts.admin>
