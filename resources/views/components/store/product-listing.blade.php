{{--
    Shared product listing body: filters (sidebar on desktop, bottom sheet on mobile),
    sort control, results grid and pagination. Filter markup arrives via the $sidebar slot.
--}}
@props(['products', 'filters', 'action'])

@php
    $activeFilterCount = count($filters->categorySlugs) + count($filters->brandSlugs)
        + ($filters->minPrice !== null || $filters->maxPrice !== null ? 1 : 0) + ($filters->inStockOnly ? 1 : 0);
@endphp

@if ($products->isNotEmpty())
    <x-analytics.event name="view_item_list" :params="[
        'item_list_name' => request()->route()?->getName() ?? 'listing',
        'items' => $products->take(12)->values()->map(fn ($product, $index) => array_filter(['item_id' => $product->sku, 'item_name' => $product->name, 'item_brand' => $product->brand?->name, 'price' => (float) $product->currentPrice(), 'index' => $index]))->all(),
    ]" />
@endif
@if ($products->isNotEmpty() && ! $filters->isNarrowed())
    @php
        $itemListSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'numberOfItems' => $products->total(),
            'itemListElement' => $products->values()->map(fn ($product, $index) => [
                '@type' => 'ListItem',
                'position' => $products->firstItem() + $index,
                'url' => route('products.show', $product),
                'name' => $product->name,
            ])->all(),
        ];
    @endphp
    @push('structured-data')
        <script type="application/ld+json">@json($itemListSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
    @endpush
@endif
@if (filled($filters->search) && $products->currentPage() === 1)
    <x-analytics.event name="search" :params="['search_term' => $filters->search]" />
@endif

<div x-data="{ filtersOpen: false }" x-effect="document.body.classList.toggle('overflow-hidden', filtersOpen && window.innerWidth < 1024)"
    class="grid gap-8 lg:grid-cols-[15rem_1fr]">

    <div x-show="filtersOpen" x-transition.opacity x-cloak x-on:click="filtersOpen = false" class="fixed inset-0 z-50 bg-ink-950/50 lg:hidden"></div>

    <aside aria-label="Filters"
        class="fixed inset-x-0 bottom-0 z-50 max-h-[85vh] translate-y-full overflow-y-auto rounded-t-lg bg-white p-5 pb-8 shadow-xl transition-transform duration-200 lg:static lg:z-auto lg:max-h-none lg:translate-y-0 lg:overflow-visible lg:rounded-none lg:bg-transparent lg:p-0 lg:shadow-none"
        :class="filtersOpen && '!translate-y-0'">
                <div class="-mx-5 -mt-5 mb-4 flex items-center justify-between border-b border-line px-5 py-3 lg:hidden">
            <p class="text-base font-semibold text-ink-900">Filter products</p>
            <button type="button" x-on:click="filtersOpen = false" class="flex size-9 items-center justify-center rounded-md text-ink-800 hover:bg-surface">
                <span class="sr-only">Close filters</span><x-icon name="x" class="size-5" />
            </button>
        </div>
        <div class="lg:sticky lg:top-36">
            <p class="mb-4 hidden border-b border-line pb-3 text-sm font-semibold text-ink-900 lg:block">Filters</p>
            {{ $sidebar }}
        </div>
    </aside>

    <section aria-label="Products">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-line pb-3">
            <p class="text-sm text-muted" aria-live="polite">
                <span class="font-semibold text-ink-900">{{ $products->total() }}</span> {{ str('product')->plural($products->total()) }}
                @if (filled($filters->search))
                    for “<span class="font-medium text-ink-900">{{ $filters->search }}</span>”
                @endif
            </p>

            <div class="flex items-center gap-2">
                <button type="button" x-on:click="filtersOpen = true" :aria-expanded="filtersOpen.toString()"
                    class="relative inline-flex h-9 items-center gap-1.5 rounded-md border border-line bg-white px-3 text-sm font-medium text-ink-900 shadow-sm hover:bg-surface lg:hidden">
                    <x-icon name="filter" class="size-4" /> Filters
                    @if ($activeFilterCount > 0)
                        <span class="flex h-5 min-w-5 items-center justify-center rounded bg-brand-600 px-1 text-[11px] font-semibold text-white">{{ $activeFilterCount }}</span>
                    @endif
                </button>

                <form method="GET" action="{{ $action }}" class="flex items-center gap-2">
                    @foreach (request()->except(['sort', 'page']) as $key => $value)
                        @foreach ((array) $value as $item)
                            <input type="hidden" name="{{ is_array($value) ? $key.'[]' : $key }}" value="{{ $item }}">
                        @endforeach
                    @endforeach
                    <label for="sort" class="hidden text-sm text-muted sm:inline">Sort by</label>
                    <div class="relative">
                        <select id="sort" name="sort" x-data x-on:change="$el.form.submit()"
                            class="h-9 appearance-none rounded-md border border-line bg-white pr-8 pl-3 text-sm text-ink-900 shadow-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none">
                            @foreach (\App\Enums\ProductSort::options() as $value => $label)
                                <option value="{{ $value }}" @selected($filters->sort->value === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-muted" />
                    </div>
                    <noscript><x-ui.button type="submit" size="sm" variant="secondary">Apply</x-ui.button></noscript>
                </form>
            </div>
        </div>

        @if ($errors->any())
            <x-ui.alert type="error" class="mb-6">{{ $errors->first() }}</x-ui.alert>
        @endif

        @if ($products->isEmpty())
            <x-ui.empty-state title="No products match your search"
                :description="filled($filters->search) ? 'Nothing matched “'.$filters->search.'”. Check the part number, try fewer words, or remove a filter.' : 'Try a different part number, remove a filter, or browse all products.'">
                <div class="flex flex-wrap justify-center gap-2">
                    <x-ui.button :href="route('shop')">Browse all products</x-ui.button>
                    <x-ui.button :href="route('pages.contact')" variant="secondary">Ask us to find it</x-ui.button>
                </div>
            </x-ui.empty-state>
        @else
            <x-store.product-grid :products="$products" :columns="3" :highlight="$filters->search" />
            <x-ui.pagination :paginator="$products" />
        @endif
    </section>
</div>
