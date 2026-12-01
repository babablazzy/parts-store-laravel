@php
    $pageTitle = filled($filters->search) ? "Search results for “{$filters->search}”" : 'Shop all electronics spare parts';
    $page = $products->currentPage();
@endphp

<x-layouts.store
    :title="$page > 1 ? $pageTitle.' — Page '.$page : $pageTitle"
    description="Browse electronics spare parts by category, brand, price and availability. Search TV backlight strips, power boards, mainboards, screens and components by part number."
    :canonical="$page > 1 ? route('shop', ['page' => $page]) : route('shop')"
    :robots="$filters->isNarrowed() ? 'noindex, follow' : null">

    <x-store.page-hero :title="$pageTitle" :breadcrumbs="[['label' => 'Shop']]"
        description="Filter by category, brand, price and availability — or search any part number.">

        @if ($categories->isNotEmpty())
            <ul class="scrollbar-none -mx-4 mt-5 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:flex-wrap sm:px-0" aria-label="Quick categories">
                @foreach ($categories->flatMap(fn ($category) => $category->children->isEmpty() ? [$category] : $category->children) as $quickCategory)
                    <li class="shrink-0">
                        <a href="{{ route('categories.show', $quickCategory) }}" class="inline-flex h-8 items-center rounded-md border border-line bg-white px-3 text-sm text-ink-800 hover:border-ink-700/30 hover:text-brand-700">
                            {{ $quickCategory->name }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-store.page-hero>

    <div class="bg-white">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
            <x-store.product-listing :products="$products" :filters="$filters" :action="route('shop')">
                <x-slot:sidebar>
                    <x-store.product-filters :filters="$filters" :action="route('shop')" :categories="$categories" :brands="$brands" />
                </x-slot:sidebar>
            </x-store.product-listing>
        </div>
    </div>
</x-layouts.store>
