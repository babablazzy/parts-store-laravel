{{-- Slide-over mini cart. Contents come from the server via $store.cart. --}}
<div x-data x-show="$store.cart.open" x-cloak class="fixed inset-0 z-[55]" role="dialog" aria-modal="true" aria-labelledby="mini-cart-title"
    x-on:keydown.escape.window="$store.cart.open = false"
    x-effect="document.body.classList.toggle('overflow-hidden', $store.cart.open)">
    <div x-show="$store.cart.open" x-transition.opacity class="fixed inset-0 bg-ink-950/50" x-on:click="$store.cart.open = false"></div>

    <aside x-show="$store.cart.open"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
        class="fixed inset-y-0 right-0 flex w-full max-w-md flex-col bg-white shadow-xl">
        <header class="flex items-center justify-between border-b border-line px-5 py-4">
            <h2 id="mini-cart-title" class="flex items-center gap-2 text-lg font-semibold text-ink-900">
                Your cart
                <span class="text-sm font-normal text-muted">(<span x-text="$store.cart.count"></span>)</span>
            </h2>
            <button type="button" x-on:click="$store.cart.open = false" class="flex size-9 items-center justify-center rounded-md text-ink-800 hover:bg-surface">
                <span class="sr-only">Close cart</span><x-icon name="x" class="size-5" />
            </button>
        </header>

        <div class="flex-1 overflow-y-auto px-5 py-4" :aria-busy="$store.cart.loading.toString()">
            <template x-if="$store.cart.loading && ! $store.cart.loaded">
                <div class="space-y-4">
                    <x-ui.skeleton class="h-16" /><x-ui.skeleton class="h-16" /><x-ui.skeleton class="h-16" />
                </div>
            </template>

            <template x-if="$store.cart.loaded && $store.cart.items.length === 0">
                <div class="flex flex-col items-center py-12 text-center">
                    <span class="flex size-14 items-center justify-center rounded-md border border-line bg-surface text-muted"><x-icon name="cart" class="size-7" /></span>
                    <p class="mt-4 font-semibold text-ink-900">Your cart is empty</p>
                    <p class="mt-1 text-sm text-muted">Find the part you need by searching its number.</p>
                    <x-ui.button :href="route('shop')" class="mt-5" size="sm">Browse products</x-ui.button>
                </div>
            </template>

            <ul class="divide-y divide-line" x-show="$store.cart.items.length">
                <template x-for="item in $store.cart.items" :key="item.id">
                    <li class="flex gap-3 py-3" :class="item.issue && 'bg-red-50/60'">
                        <a :href="item.url" class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded border border-line bg-white">
                            <img x-show="item.image" :src="item.image" alt="" class="size-full object-contain p-1">
                        </a>
                        <div class="min-w-0 flex-1">
                            <a :href="item.url" class="line-clamp-2 text-sm font-medium text-ink-900 hover:text-brand-700" x-text="item.name"></a>
                            <p class="font-mono text-xs text-muted" x-text="item.sku"></p>
                            <p x-show="item.issue" class="mt-1 text-xs font-medium text-red-700" x-text="item.issue"></p>
                            <div class="mt-1.5 flex items-center justify-between gap-2">
                                <span class="text-xs text-muted"><span x-text="item.quantity"></span> × <span x-text="item.formatted_unit_price"></span></span>
                                <span class="text-sm font-semibold text-ink-900 tabular-nums" x-text="item.formatted_line_total"></span>
                            </div>
                        </div>
                        <button type="button" x-on:click="$store.cart.remove(item.id)" :disabled="$store.cart.busyItem === item.id"
                            class="self-start rounded p-1 text-muted hover:bg-red-50 hover:text-red-600 disabled:opacity-40" :aria-label="`Remove ${item.name}`">
                            <x-icon name="x" class="size-4" />
                        </button>
                    </li>
                </template>
            </ul>
        </div>

        <footer class="border-t border-line bg-surface p-5" x-show="$store.cart.items.length">
            <div class="flex items-center justify-between">
                <span class="text-sm text-muted">Subtotal</span>
                <span class="text-lg font-semibold text-ink-900 tabular-nums" x-text="$store.cart.subtotal"></span>
            </div>
            <p class="mt-1 text-xs text-muted">Delivery is calculated at checkout.</p>
            <div class="mt-4 grid grid-cols-2 gap-2">
                <x-ui.button :href="route('cart.show')" variant="secondary">View cart</x-ui.button>
                <x-ui.button :href="route('checkout')" >Checkout</x-ui.button>
            </div>
        </footer>
    </aside>
</div>
