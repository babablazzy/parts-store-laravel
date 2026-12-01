<x-layouts.store
    :description="config('seo.home_description') ?: 'Buy genuine electronics spare parts online: TV screens, LED backlight strips, power boards, mainboards, capacitors and LED drivers. Search by part number and ship across Nigeria.'"
    :canonical="route('home')">

    @php
        $websiteSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => config('store.name'),
            'url' => route('home'),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => route('shop').'?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];
        $trustPoints = [
            ['icon' => 'cpu', 'title' => 'Matched by part number', 'body' => 'SKU, manufacturer part number and compatible models on every listing.'],
            ['icon' => 'shield-check', 'title' => 'Tested before dispatch', 'body' => 'Boards and panels are inspected, with warranty terms per product.'],
            ['icon' => 'truck', 'title' => 'Delivery nationwide', 'body' => 'Across Nigeria and internationally, packed for fragile parts.'],
            ['icon' => 'chat', 'title' => 'Help from technicians', 'body' => 'Send a model number and we will identify the part.'],
        ];
    @endphp

    @push('structured-data')
        <script type="application/ld+json">@json($websiteSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
    @endpush

    @php
        // Free photo by Robin Glauser on Unsplash (unsplash.com/photos/zP7X_B86xOg), served resized and compressed by Unsplash's image CDN.
        $heroPhoto = fn (int $width): string => "https://images.unsplash.com/photo-1555664424-778a1e5e1b48?w={$width}&q=60&auto=format&fit=crop&crop=entropy&ar=16:10";
    @endphp

    @push('meta')
        <link rel="preconnect" href="https://images.unsplash.com" crossorigin>
    @endpush

    {{-- Search-first introduction --}}
    <section class="border-b border-line bg-surface">
        <div class="mx-auto grid max-w-7xl gap-4 px-4 pt-4 pb-5 sm:px-6 sm:py-10 md:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)] md:items-center md:gap-8 lg:gap-12 lg:px-8">
            <figure class="overflow-hidden rounded-md border border-line bg-white shadow-card md:order-last">
                <img src="{{ $heroPhoto(720) }}"
                    srcset="{{ $heroPhoto(480) }} 480w, {{ $heroPhoto(720) }} 720w, {{ $heroPhoto(960) }} 960w"
                    sizes="(min-width: 1280px) 560px, (min-width: 768px) 44vw, 100vw"
                    width="1200" height="750" alt="Electronic components laid out on a white bench: modules, sensors, an LCD screen, switches and a battery pack"
                    fetchpriority="high" decoding="async" class="block aspect-[16/7] h-auto w-full object-cover md:aspect-[16/10]">
            </figure>

            <div class="min-w-0">
                <h1 class="max-w-2xl text-xl leading-snug font-semibold tracking-tight text-balance text-ink-900 sm:text-3xl lg:text-4xl lg:leading-tight">
                    Electronics spare parts, matched by part number
                </h1>
                <p class="mt-3 hidden max-w-2xl text-base leading-7 text-muted sm:block">
                    TV screens, backlight strips, power boards, mainboards and components for repair technicians and households.
                </p>

                <x-ui.search-bar size="lg" input-id="hero-search" class="mt-6 hidden max-w-2xl md:block" placeholder="Part number, model or brand, e.g. EAX67209001" />

                @if ($popularPartCategories->isNotEmpty())
                    <div class="mt-3 flex items-center gap-2 text-sm md:mt-4">
                        <span class="shrink-0 text-muted">Popular:</span>
                        <ul class="scrollbar-none -mr-4 flex gap-2 overflow-x-auto pr-4 md:mr-0 md:flex-wrap md:pr-0">
                            @foreach ($popularPartCategories->take(5) as $category)
                                <li class="shrink-0"><a href="{{ route('categories.show', $category) }}" class="inline-flex h-8 items-center rounded-md border border-line bg-white px-2.5 font-medium text-ink-800 hover:border-ink-700/30 hover:text-brand-700">{{ $category->name }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Trust information: titles only on phones, with detail from tablet up --}}
    <section aria-label="Why customers buy from us" class="border-b border-line bg-white">
        <ul role="list" class="mx-auto grid max-w-7xl grid-cols-2 gap-x-4 gap-y-3 px-4 py-4 sm:gap-x-8 sm:gap-y-4 sm:px-6 sm:py-6 lg:grid-cols-4 lg:px-8">
            @foreach ($trustPoints as $point)
                <li class="flex items-start gap-2 sm:gap-3">
                    <x-icon :name="$point['icon']" class="mt-0.5 size-4.5 shrink-0 text-brand-600 sm:size-5" />
                    <span>
                        <span class="block text-[13px] leading-5 font-medium text-ink-900 sm:text-sm sm:font-semibold">{{ $point['title'] }}</span>
                        <span class="mt-0.5 hidden text-sm leading-5 text-muted sm:block">{{ $point['body'] }}</span>
                    </span>
                </li>
            @endforeach
        </ul>
    </section>

    <div class="mx-auto max-w-7xl space-y-12 px-4 py-10 sm:px-6 sm:py-12 lg:px-8">
        {{-- Categories --}}
        @if ($topCategories->isNotEmpty())
            <section aria-labelledby="shop-by-category">
                <x-store.section-heading id="shop-by-category" title="Shop by category" :href="route('shop')" link-label="All products" />
                <ul role="list" class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($topCategories as $category)
                        <li class="min-w-0">
                            <a href="{{ route('categories.show', $category) }}" class="flex items-center gap-3 rounded-md border border-line bg-white p-3 hover:border-ink-700/30">
                                <x-store.category-icon :category="$category" size="sm" />
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-medium text-ink-900">{{ $category->name }}</span>
                                    @if ($category->children->isNotEmpty())
                                        <span class="block truncate text-xs text-muted">{{ $category->children->pluck('name')->join(', ') }}</span>
                                    @endif
                                </span>
                                <x-icon name="chevron-right" class="size-4 text-muted" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Featured products --}}
        @if ($featuredProducts->isNotEmpty())
            <section aria-labelledby="featured-products">
                <x-store.section-heading id="featured-products" title="Featured parts" :href="route('shop')" />
                <x-store.product-grid :products="$featuredProducts" />
            </section>
        @endif

        {{-- Popular part types --}}
        @if ($popularPartCategories->isNotEmpty())
            <section aria-labelledby="popular-parts">
                <x-store.section-heading id="popular-parts" title="Popular part types" subtitle="The categories technicians search most." />
                <ul role="list" class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6 [&>li]:min-w-0">
                    @foreach ($popularPartCategories as $category)
                        <li>
                            <a href="{{ route('categories.show', $category) }}" class="flex h-full items-center gap-3 rounded-md border border-line bg-white p-3 hover:border-ink-700/30">
                                <x-store.category-icon :category="$category" size="sm" />
                                <span class="min-w-0">
                                    <span class="block text-sm leading-5 font-medium text-ink-900">{{ $category->name }}</span>
                                    <span class="block text-xs text-muted tabular-nums">{{ $category->products_count }} {{ str('item')->plural($category->products_count) }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Recently added --}}
        @if ($recentProducts->isNotEmpty())
            <section aria-labelledby="recent-products">
                <x-store.section-heading id="recent-products" title="Recently added" :href="route('shop', ['sort' => 'newest'])" />
                <x-store.product-grid :products="$recentProducts" />
            </section>
        @endif

        {{-- Featured brands --}}
        @if ($featuredBrands->isNotEmpty())
            <section aria-labelledby="featured-brands">
                <x-store.section-heading id="featured-brands" title="Shop by brand" />
                <ul role="list" class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6">
                    @foreach ($featuredBrands as $brand)
                        <li>
                            <a href="{{ route('brands.show', $brand) }}" class="flex h-full flex-col items-center justify-center gap-1 rounded-md border border-line bg-white px-3 py-4 text-center hover:border-ink-700/30">
                                @if ($brand->logoUrl())
                                    <img src="{{ $brand->logoUrl() }}" alt="{{ $brand->name }} logo" class="h-10 object-contain" loading="lazy">
                                @endif
                                <span class="text-sm font-medium text-ink-900">{{ $brand->name }}</span>
                                <span class="text-xs text-muted tabular-nums">{{ $brand->products_count }} {{ str('part')->plural($brand->products_count) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Parts sourcing --}}
        <section aria-labelledby="part-sourcing" class="flex flex-col gap-4 rounded-md border border-line bg-surface p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div class="max-w-2xl">
                <h2 id="part-sourcing" class="text-lg font-semibold text-ink-900">Can’t find your part?</h2>
                <p class="mt-1 text-sm leading-6 text-muted">Send us the board number, panel model or a photo of the label. We source hard-to-find parts for many TV brands.</p>
            </div>
            <x-ui.button :href="route('pages.contact')" variant="secondary" class="shrink-0 self-start sm:self-auto">Request a part</x-ui.button>
        </section>
    </div>
</x-layouts.store>
