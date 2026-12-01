@php
    $category = $product->category;
    $breadcrumbs = array_values(array_filter([
        ['label' => 'Shop', 'url' => route('shop')],
        $category->parent ? ['label' => $category->parent->name, 'url' => route('categories.show', $category->parent)] : null,
        ['label' => $category->name, 'url' => route('categories.show', $category)],
        ['label' => $product->name],
    ]));
    $stockStatus = $product->stockStatus();
    $specificationGroups = $product->groupedSpecifications();
    $primaryImage = $product->images->first();
    $contactPhone = config('store.contact.phone');
    $maxQuantity = $product->allow_backorders ? App\Services\Cart\CartService::MAX_LINE_QUANTITY : max(1, min($product->availableQuantity(), App\Services\Cart\CartService::MAX_LINE_QUANTITY));

    $keyFacts = array_filter([
        'Brand' => $product->brand?->name,
        'SKU' => $product->sku,
        'Part number (MPN)' => $product->mpn,
        'Product type' => $product->product_type_label,
        'Condition' => $product->condition->label(),
    ]);

    $sections = [
        'description' => ['Description', 'info'],
        'specifications' => ['Specifications', 'cpu'],
        'compatibility' => ['Compatibility', 'check-circle'],
        'warranty' => ['Warranty', 'shield-check'],
        'shipping' => ['Shipping', 'truck'],
    ];
@endphp

<x-layouts.store
    :title="$product->seoTitle()"
    :description="$product->seoDescription()"
    :canonical="$product->canonical_url ?: route('products.show', $product)"
    :image="$primaryImage?->src()"
    type="product">

    @push('meta')
        <meta property="product:price:amount" content="{{ $product->price }}">
        <meta property="product:price:currency" content="{{ $product->currency }}">
        <meta property="product:availability" content="{{ $stockStatus->isPurchasable() ? 'in stock' : 'out of stock' }}">
        <meta property="product:condition" content="{{ $product->condition->value === 'new' ? 'new' : ($product->condition->value === 'refurbished' ? 'refurbished' : 'used') }}">
        @if ($product->brand)
            <meta property="product:brand" content="{{ $product->brand->name }}">
        @endif
    @endpush

    @php($productSchema = App\Support\ProductStructuredData::for($product))
    <x-analytics.event name="view_item" :params="[
        'currency' => 'NGN',
        'value' => (float) $product->currentPrice(),
        'items' => [array_filter(['item_id' => $product->sku, 'item_name' => $product->name, 'item_brand' => $product->brand?->name, 'item_category' => $product->category?->name, 'price' => (float) $product->currentPrice()])],
    ]" />

    @push('structured-data')
        <script type="application/ld+json">@json($productSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
    @endpush

    <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
        <x-ui.breadcrumbs :items="$breadcrumbs" />
    </div>

    {{-- General product information --}}
    <section class="mx-auto grid max-w-7xl gap-8 px-4 pt-5 pb-10 sm:px-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:gap-12 lg:px-8" aria-label="Product overview">
        <x-store.product-gallery :images="$product->images" :product-name="$product->name" class="lg:sticky lg:top-36 lg:self-start" />

        <div class="flex min-w-0 flex-col">
            <p class="text-sm text-muted">
                @if ($product->brand)
                    <a href="{{ route('brands.show', $product->brand) }}" class="font-medium text-brand-700 hover:underline">{{ $product->brand->name }}</a>
                    <span aria-hidden="true">·</span>
                @endif
                {{ $product->product_type_label }}
            </p>

            <h1 class="mt-1.5 text-2xl leading-tight font-semibold tracking-tight text-ink-900 sm:text-3xl">{{ $product->name }}</h1>

            <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted">
                <span>SKU <span class="font-mono text-ink-800">{{ $product->sku }}</span></span>
                @if ($product->mpn)
                    <span>Part number <span class="font-mono text-ink-800">{{ $product->mpn }}</span></span>
                @endif
                <span>Condition <span class="text-ink-800">{{ $product->condition->label() }}</span></span>
            </p>

            <div class="mt-5 border-t border-line pt-5">
                <x-store.price :product="$product" size="lg" />
                @if ($product->isOnSale())
                    <p class="mt-1 text-sm font-medium text-red-700">You save {{ $product->formattedSaving() }}</p>
                @endif
                <x-store.stock-status :product="$product" show-quantity class="mt-2" />
            </div>

            @if ($product->short_description)
                <p class="mt-4 text-sm leading-6 text-ink-800 sm:text-base sm:leading-7">{{ $product->short_description }}</p>
            @endif

            {{-- Purchase controls. Works without JavaScript (plain form posts); Alpine adds the product without reloading. --}}
            <div x-data="{ quantity: 1, max: {{ $maxQuantity }} }" class="mt-6 rounded-md border border-line bg-surface p-4">
                <form method="POST" action="{{ route('cart.items.store') }}" class="flex gap-3"
                    x-on:submit.prevent="$store.cart.add({{ $product->id }}, quantity)">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <div class="flex h-12 shrink-0 items-center rounded-md border border-ink-700/25 bg-white shadow-[inset_0_1px_2px_rgb(16_24_40/0.06)]" role="group" aria-label="Quantity">
                        <button type="button" x-on:click="quantity = Math.max(1, quantity - 1)" class="flex h-full w-10 items-center justify-center rounded-l-md text-ink-800 hover:bg-surface disabled:text-ink-700/30 disabled:hover:bg-transparent" :disabled="quantity <= 1" @disabled(! $stockStatus->isPurchasable())>
                            <span class="sr-only">Decrease quantity</span><x-icon name="minus" class="size-4" />
                        </button>
                        <label for="quantity" class="sr-only">Quantity</label>
                        <input id="quantity" name="quantity" type="number" min="1" :max="max" x-model.number="quantity"
                            x-on:change="quantity = Math.min(max, Math.max(1, quantity || 1))"
                            class="h-full w-12 border-x border-line bg-transparent text-center text-base font-semibold text-ink-900 tabular-nums [appearance:textfield] focus:outline-none [&::-webkit-inner-spin-button]:appearance-none"
                            @disabled(! $stockStatus->isPurchasable())>
                        <button type="button" x-on:click="quantity = Math.min(max, quantity + 1)" class="flex h-full w-10 items-center justify-center rounded-r-md text-ink-800 hover:bg-surface disabled:text-ink-700/30 disabled:hover:bg-transparent" :disabled="quantity >= max" @disabled(! $stockStatus->isPurchasable())>
                            <span class="sr-only">Increase quantity</span><x-icon name="plus" class="size-4" />
                        </button>
                    </div>

                    @if ($stockStatus->isPurchasable())
                        <x-ui.button type="submit" size="lg" icon="cart" class="flex-1" ::disabled="$store.cart.loading">
                            <span x-show="! $store.cart.loading">Add to cart</span>
                            <span x-show="$store.cart.loading" x-cloak>Adding…</span>
                        </x-ui.button>
                    @else
                        <x-ui.button size="lg" class="flex-1" disabled>Out of stock</x-ui.button>
                    @endif
                </form>

                <form method="POST" action="{{ route('wishlist.toggle') }}" class="mt-2"
                    x-data="wishlistToggle({ productId: {{ $product->id }}, saved: @js($inWishlist), url: @js(route('wishlist.toggle')) })"
                    x-on:submit.prevent="toggle()">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <button type="submit" :disabled="busy" :aria-pressed="saved.toString()"
                        class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-md border border-line bg-white px-4 text-sm font-medium text-ink-900 shadow-sm transition-colors hover:bg-surface disabled:opacity-60">
                        <x-icon name="heart" class="size-4.5" ::class="saved && 'fill-current text-red-600'" />
                        <span x-text="saved ? 'Saved to wishlist' : 'Add to wishlist'">{{ $inWishlist ? 'Saved to wishlist' : 'Add to wishlist' }}</span>
                    </button>
                </form>

                <ul class="mt-4 space-y-2 border-t border-line pt-4 text-sm text-ink-800">
                    <li class="flex items-start gap-2.5"><x-icon name="truck" class="mt-0.5 size-4 shrink-0 text-muted" />Delivery across Nigeria and abroad, calculated at checkout</li>
                    <li class="flex items-start gap-2.5"><x-icon name="shield-check" class="mt-0.5 size-4 shrink-0 text-muted" />{{ $product->warrantyLabel() ?? 'Warranty terms confirmed at order' }}</li>
                    <li class="flex items-start gap-2.5">
                        <x-icon name="chat" class="mt-0.5 size-4 shrink-0 text-muted" />
                        <span>Not sure it fits? <a href="{{ route('pages.contact') }}" class="font-medium text-brand-700 hover:underline">Ask us</a>@if ($contactPhone) or call {{ $contactPhone }}@endif, quoting SKU <span class="font-mono">{{ $product->sku }}</span>.</span>
                    </li>
                </ul>
            </div>

            <dl class="mt-6 divide-y divide-line rounded-md border border-line text-sm">
                @foreach ($keyFacts as $label => $value)
                    <div class="grid grid-cols-5 gap-4 px-4 py-2.5">
                        <dt class="col-span-2 text-muted">{{ $label }}</dt>
                        <dd @class(['col-span-3 font-medium break-words text-ink-900', 'font-mono' => in_array($label, ['SKU', 'Part number (MPN)'])])>{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- Section navigation --}}
    <nav aria-label="Product details" class="z-20 border-y border-line bg-white lg:sticky lg:top-[8.75rem]">
        <ul class="scrollbar-none mx-auto flex max-w-7xl gap-6 overflow-x-auto px-4 sm:px-6 lg:px-8">
            @foreach ($sections as $anchor => [$label, $icon])
                <li class="shrink-0">
                    <a href="#{{ $anchor }}" class="inline-flex h-11 items-center border-b-2 border-transparent text-sm font-medium whitespace-nowrap text-muted transition-colors hover:border-ink-700/30 hover:text-ink-900">{{ $label }}</a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="mx-auto max-w-7xl space-y-12 px-4 py-10 sm:px-6 lg:px-8 [&>section]:scroll-mt-48">
        <section id="description" aria-labelledby="description-heading">
            <h2 id="description-heading" class="border-b border-line pb-3 text-xl font-semibold text-ink-900">Product description</h2>
            <div class="prose-store mt-4">
                @if ($product->description)
                    @foreach (preg_split('/\R{2,}/', $product->description) as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                @else
                    <p>A full description for this part is coming soon.</p>
                @endif
            </div>
        </section>

        <section id="specifications" aria-labelledby="specifications-heading">
            <div class="mb-4 border-b border-line pb-3">
                <h2 id="specifications-heading" class="text-xl font-semibold text-ink-900">Technical specifications</h2>
                <p class="mt-1 text-sm text-muted">Always compare these values with the label on your original part.</p>
            </div>
            <x-store.spec-table :groups="$specificationGroups" />
        </section>

        <section id="compatibility" aria-labelledby="compatibility-heading">
            <div class="mb-4 border-b border-line pb-3">
                <h2 id="compatibility-heading" class="text-xl font-semibold text-ink-900">Compatibility</h2>
                <p class="mt-1 text-sm text-muted">Models this part is known to fit. Check your model number on the label at the back of your device.</p>
            </div>
            <x-store.compatibility-table :compatibilities="$product->compatibilities" />
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            <section id="warranty" aria-labelledby="warranty-heading" class="scroll-mt-48 rounded-md border border-line p-5">
                <h2 id="warranty-heading" class="text-lg font-semibold text-ink-900">Warranty</h2>
                @if ($product->warrantyLabel())
                    <p class="mt-2 text-base font-semibold text-ink-900">{{ $product->warrantyLabel() }}</p>
                @endif
                <p class="mt-2 text-sm leading-6 text-ink-800">{{ $product->warranty_information ?? 'Warranty terms for this product will be confirmed at the time of order.' }}</p>
                <a href="{{ route('pages.returns') }}" class="mt-3 inline-flex items-center gap-1 text-sm font-medium text-brand-700 hover:underline">Read our return policy <x-icon name="chevron-right" class="size-4" /></a>
            </section>

            <section id="shipping" aria-labelledby="shipping-heading" class="scroll-mt-48 rounded-md border border-line p-5">
                <h2 id="shipping-heading" class="text-lg font-semibold text-ink-900">Shipping details</h2>
                <dl class="mt-3 divide-y divide-line text-sm">
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-muted">Shipping weight</dt>
                        <dd class="font-medium text-ink-900">{{ $product->weight ? rtrim(rtrim($product->weight, '0'), '.').' kg' : 'To be confirmed' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-2">
                        <dt class="text-muted">Package size</dt>
                        <dd class="font-medium text-ink-900">{{ $product->dimensionsLabel() ?? 'To be confirmed' }}</dd>
                    </div>
                    @if ($product->package_type)
                        <div class="flex justify-between gap-4 py-2">
                            <dt class="text-muted">Package type</dt>
                            <dd class="font-medium text-ink-900">{{ $product->package_type }}</dd>
                        </div>
                    @endif
                </dl>
                <p class="mt-2 text-sm leading-6 text-ink-800">Delivery costs and times depend on your location and are calculated at checkout.</p>
                <a href="{{ route('pages.shipping') }}" class="mt-3 inline-flex items-center gap-1 text-sm font-medium text-brand-700 hover:underline">Shipping information <x-icon name="chevron-right" class="size-4" /></a>
            </section>
        </div>
    </div>

    @if ($relatedProducts->isNotEmpty())
        <section class="border-t border-line bg-surface py-10" aria-labelledby="related-products">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-store.section-heading id="related-products" title="Related products" :href="route('categories.show', $category)" link-label="More in {{ $category->name }}" />
                <x-store.product-grid :products="$relatedProducts" />
            </div>
        </section>
    @endif

    {{-- Mobile purchase bar: appears once the main buy box scrolls out of view. --}}
    <div x-data="{ visible: false }" x-on:scroll.window.throttle.100ms="visible = window.scrollY > 900"
        x-effect="$dispatch('purchase-bar', { visible })"
        x-show="visible" x-cloak
        class="fixed inset-x-0 bottom-[calc(3.5rem+env(safe-area-inset-bottom))] z-30 flex items-center gap-3 border-t border-line bg-white px-4 py-2.5 shadow-lift lg:hidden">
        <div class="min-w-0 flex-1">
            <p class="truncate text-xs text-muted">{{ $product->name }}</p>
            <p class="font-semibold text-ink-900 tabular-nums">{{ $product->formattedPrice() }}</p>
        </div>
        @if ($stockStatus->isPurchasable())
            <x-ui.button size="sm" icon="cart" x-on:click="$store.cart.add({{ $product->id }}, 1)" ::disabled="$store.cart.loading">Add</x-ui.button>
        @else
            <span class="text-sm font-medium text-muted">Unavailable</span>
        @endif
    </div>
</x-layouts.store>
