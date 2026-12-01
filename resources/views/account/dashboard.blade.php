<x-layouts.account :title="'Hello, '.$user->firstNameOrName()">
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-3" aria-label="Account overview">
        <a href="{{ route('cart.show') }}" class="group flex items-center gap-4 rounded-md border border-line bg-white p-4 transition-colors hover:border-ink-700/30">
            <span class="flex size-12 items-center justify-center rounded-md border border-line bg-surface font-semibold text-ink-700"><x-icon name="cart" class="size-6" /></span>
            <span><span class="block text-xl font-semibold text-ink-900 tabular-nums">{{ $cartCount }}</span><span class="text-sm text-muted">{{ str('item')->plural($cartCount) }} in your cart</span></span>
        </a>
        <a href="{{ route('account.wishlist') }}" class="group flex items-center gap-4 rounded-md border border-line bg-white p-4 transition-colors hover:border-ink-700/30">
            <span class="flex size-12 items-center justify-center rounded-md border border-line bg-surface font-semibold text-ink-700"><x-icon name="heart" class="size-6" /></span>
            <span><span class="block text-xl font-semibold text-ink-900 tabular-nums">{{ $wishlistCount }}</span><span class="text-sm text-muted">saved {{ str('product')->plural($wishlistCount) }}</span></span>
        </a>
        <a href="{{ route('account.addresses.index') }}" class="group flex items-center gap-4 rounded-md border border-line bg-white p-4 transition-colors hover:border-ink-700/30">
            <span class="flex size-12 items-center justify-center rounded-md border border-line bg-surface font-semibold text-ink-700"><x-icon name="map-pin" class="size-6" /></span>
            <span><span class="block text-xl font-semibold text-ink-900 tabular-nums">{{ $addressCount }}</span><span class="text-sm text-muted">saved {{ str('address')->plural($addressCount) }}</span></span>
        </a>
    </section>

    <section class="rounded-2xl border border-line bg-white shadow-card" aria-labelledby="orders-heading">
        <header class="flex items-center justify-between border-b border-line px-5 py-4">
            <h2 id="orders-heading" class="font-semibold text-ink-900">Recent orders</h2>
            @if ($recentOrders->isNotEmpty())
                <a href="{{ route('account.orders.index') }}" class="text-sm font-semibold text-brand-700 hover:text-brand-800">View all</a>
            @endif
        </header>
        @if ($recentOrders->isEmpty())
            <div class="p-5">
                <x-ui.empty-state icon="cube" title="No orders yet" description="Your orders will appear here once you place them.">
                    <x-ui.button :href="route('shop')" size="sm">Browse products</x-ui.button>
                </x-ui.empty-state>
            </div>
        @else
            <ul class="divide-y divide-line">
                @foreach ($recentOrders as $order)
                    <li>
                        <a href="{{ route('account.orders.show', $order) }}" class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 hover:bg-surface">
                            <span class="min-w-0">
                                <span class="block font-mono text-sm font-semibold text-ink-900">{{ $order->number }}</span>
                                <span class="block text-xs text-muted">{{ $order->placed_at?->format('j M Y') }}</span>
                            </span>
                            <span class="flex items-center gap-2">
                                <x-ui.badge :color="$order->status->badgeColor()" dot>{{ $order->status->label() }}</x-ui.badge>
                                <span class="text-sm font-semibold">{{ $order->money($order->grand_total) }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <section class="rounded-2xl border border-line bg-white shadow-card" aria-labelledby="wishlist-heading">
            <header class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 id="wishlist-heading" class="font-semibold">Wishlist</h2>
                <a href="{{ route('account.wishlist') }}" class="text-sm font-semibold text-brand-700 hover:text-brand-800">View all</a>
            </header>
            @if ($recentWishlistItems->isEmpty())
                <p class="p-5 text-sm text-muted">Tap the heart on any product page to save it here.</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($recentWishlistItems as $item)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <x-admin.product-thumb :product="$item->product" />
                            <a href="{{ route('products.show', $item->product) }}" class="min-w-0 flex-1 truncate text-sm font-semibold text-ink-900 hover:text-brand-700">{{ $item->product->name }}</a>
                            <span class="text-sm font-semibold text-brand-800">{{ $item->product->formattedPrice() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="rounded-2xl border border-line bg-white shadow-card" aria-labelledby="addresses-heading">
            <header class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 id="addresses-heading" class="font-semibold">Default addresses</h2>
                <a href="{{ route('account.addresses.index') }}" class="text-sm font-semibold text-brand-700 hover:text-brand-800">Manage</a>
            </header>
            <div class="grid gap-4 p-5 sm:grid-cols-2">
                @foreach (['Shipping' => $defaultShipping, 'Billing' => $defaultBilling] as $kind => $address)
                    <div class="rounded-xl bg-surface p-4 text-sm ring-1 ring-line">
                        <p class="text-xs font-semibold tracking-wide text-muted uppercase">{{ $kind }}</p>
                        @if ($address)
                            <p class="mt-1 font-semibold text-ink-900">{{ $address->recipient_name }}</p>
                            @foreach ($address->lines() as $line)<p class="text-muted">{{ $line }}</p>@endforeach
                        @else
                            <p class="mt-1 text-muted">Not set yet.</p>
                            <a href="{{ route('account.addresses.create') }}" class="mt-1 inline-block font-semibold text-brand-700">Add an address</a>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2" aria-label="Shortcuts">
        <a href="{{ route('account.profile') }}" class="flex items-center gap-3 rounded-2xl border border-line bg-white p-4 shadow-card hover:border-brand-200">
            <x-icon name="user" class="size-6 text-brand-600" />
            <span><span class="block font-semibold text-ink-900">Profile details</span><span class="text-sm text-muted">Name, email and phone number</span></span>
        </a>
        <a href="{{ route('account.security') }}" class="flex items-center gap-3 rounded-2xl border border-line bg-white p-4 shadow-card hover:border-brand-200">
            <x-icon name="shield-check" class="size-6 text-emerald-600" />
            <span><span class="block font-semibold text-ink-900">Account security</span><span class="text-sm text-muted">Change your password</span></span>
        </a>
    </section>
</x-layouts.account>
