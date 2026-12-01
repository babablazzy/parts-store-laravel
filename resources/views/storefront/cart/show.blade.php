<x-layouts.store title="Your cart" description="Review the parts in your cart." robots="noindex, nofollow">
    <x-store.page-hero title="Your cart" :breadcrumbs="[['label' => 'Cart']]" eyebrow="Shopping cart" />

    <div class="bg-surface" x-data x-init="$store.cart.apply(@js($cart))">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            {{-- Server-rendered first view; Alpine keeps it in sync with every change. --}}
            <template x-if="$store.cart.loaded && $store.cart.items.length === 0">
                <x-ui.empty-state icon="cart" title="Your cart is empty" description="Search for a part number or browse the catalogue to add parts.">
                    <x-ui.button :href="route('shop')">Continue shopping</x-ui.button>
                </x-ui.empty-state>
            </template>

            <div x-show="$store.cart.items.length" @if (! $cart['items']) x-cloak @endif class="grid grid-cols-1 gap-6 lg:grid-cols-[1fr_22rem] lg:gap-8">
                <section aria-label="Cart items" class="min-w-0">
                    <div class="mb-3 flex items-center justify-between">
                        <p class="text-sm text-muted"><span class="font-semibold text-ink-900" x-text="$store.cart.count">{{ $cart['count'] }}</span> items</p>
                        <button type="button" x-on:click="$store.cart.clear()" class="text-sm font-semibold text-red-600 hover:text-red-700">Clear cart</button>
                    </div>

                    <ul class="space-y-3">
                        <template x-for="item in $store.cart.items" :key="item.id">
                            <li class="relative rounded-2xl border bg-white p-4 shadow-card transition" :class="[item.issue ? 'border-red-200' : 'border-line', $store.cart.busyItem === item.id && 'opacity-60']">
                                <div class="flex gap-4">
                                    <a :href="item.url" class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-md border border-ink-700/25 bg-white sm:size-24">
                                        <img x-show="item.image" :src="item.image" :alt="item.name" class="size-full object-contain p-1.5">
                                    </a>
                                    <div class="min-w-0 flex-1">
                                        <p x-show="item.brand" class="text-xs text-muted" x-text="item.brand"></p>
                                        <a :href="item.url" class="line-clamp-2 font-semibold text-ink-900 hover:text-brand-700" x-text="item.name"></a>
                                        <p class="font-mono text-xs text-muted">SKU <span x-text="item.sku"></span></p>
                                        <p class="mt-1 text-sm text-muted">
                                            <span x-text="item.formatted_unit_price"></span> each
                                            <del x-show="item.formatted_regular_price" class="ml-1 text-xs text-muted" x-text="item.formatted_regular_price"></del>
                                        </p>
                                        <p x-show="item.issue" class="mt-2 rounded-lg bg-red-50 px-2.5 py-1.5 text-xs font-semibold text-red-700" x-text="item.issue"></p>
                                    </div>
                                </div>

                                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-3">
                                    <div class="flex h-10 items-center rounded-md border border-ink-700/25 bg-white" role="group" :aria-label="`Quantity for ${item.name}`">
                                        <button type="button" x-on:click="$store.cart.update(item.id, item.quantity - 1)" :disabled="item.quantity <= 1 || $store.cart.busyItem === item.id"
                                            class="flex size-10 items-center justify-center rounded-l-md text-muted hover:bg-surface disabled:text-ink-700/30">
                                            <span class="sr-only">Decrease</span><x-icon name="minus" class="size-4" />
                                        </button>
                                        <input type="number" min="1" :max="item.max_quantity" :value="item.quantity" :aria-label="`Quantity of ${item.name}`"
                                            x-on:change="$store.cart.update(item.id, Math.max(1, parseInt($event.target.value) || 1))"
                                            class="h-full w-12 bg-transparent text-center text-sm font-semibold [appearance:textfield] focus:outline-none [&::-webkit-inner-spin-button]:appearance-none">
                                        <button type="button" x-on:click="$store.cart.update(item.id, item.quantity + 1)" :disabled="item.quantity >= item.max_quantity || $store.cart.busyItem === item.id"
                                            class="flex size-10 items-center justify-center rounded-r-md text-muted hover:bg-surface disabled:text-ink-700/30">
                                            <span class="sr-only">Increase</span><x-icon name="plus" class="size-4" />
                                        </button>
                                    </div>
                                    <div class="flex items-center gap-4">
                                        <span class="text-lg font-semibold text-ink-900" x-text="item.formatted_line_total"></span>
                                        <button type="button" x-on:click="$store.cart.remove(item.id)" :disabled="$store.cart.busyItem === item.id"
                                            class="text-sm font-semibold text-red-600 hover:text-red-700 disabled:opacity-40">Remove</button>
                                    </div>
                                </div>
                            </li>
                        </template>
                    </ul>

                    <noscript>
                        <x-ui.alert type="info" class="mt-4">Turn on JavaScript to change quantities on this page.</x-ui.alert>
                    </noscript>
                </section>

                <aside aria-label="Order summary" class="lg:sticky lg:top-40 lg:self-start">
                    <div class="rounded-2xl border border-line bg-white p-5 shadow-card">
                        <h2 class="font-semibold">Order summary</h2>
                        <dl class="mt-4 space-y-2 text-sm">
                            <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd class="font-semibold text-ink-900" x-text="$store.cart.subtotal">{{ $cart['formatted_subtotal'] }}</dd></div>
                            <div class="flex justify-between"><dt class="text-muted">Delivery</dt><dd class="text-muted">Calculated at checkout</dd></div>
                        </dl>
                        <div class="mt-4 flex items-center justify-between border-t border-line pt-4">
                            <span class="font-semibold">Total</span>
                            <span class="text-2xl font-semibold text-brand-800" x-text="$store.cart.subtotal">{{ $cart['formatted_subtotal'] }}</span>
                        </div>
                        <p x-show="$store.cart.hasIssues" class="mt-3 rounded-lg bg-red-50 p-2.5 text-xs font-semibold text-red-700">Some items need attention before you can check out.</p>
                        <x-ui.button :href="route('checkout')" variant="accent" size="lg" class="mt-4 w-full" icon="shield-check">Proceed to checkout</x-ui.button>
                        <x-ui.button :href="route('shop')" variant="secondary" class="mt-2 w-full">Continue shopping</x-ui.button>
                        <p class="mt-3 text-xs text-muted">Prices are checked against our catalogue every time your cart changes. Items are not reserved until you place an order.</p>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</x-layouts.store>
