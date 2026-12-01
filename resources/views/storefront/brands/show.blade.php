@php
    $page = $products->currentPage();
@endphp

<x-layouts.store
    :title="$brand->seoTitle().($page > 1 ? ' — Page '.$page : '')"
    :description="$brand->seoDescription()"
    :canonical="$page > 1 ? route('brands.show', [$brand, 'page' => $page]) : route('brands.show', $brand)"
    :image="$brand->logoUrl()"
    :robots="$filters->isNarrowed() ? 'noindex, follow' : null">

    <x-store.page-hero :title="$brand->name.' spare parts'" :breadcrumbs="[['label' => 'Shop', 'url' => route('shop')], ['label' => $brand->name]]"
        :description="$brand->description">
        @if ($brand->logoUrl())
            <x-slot:icon>
                <div class="flex size-16 shrink-0 items-center justify-center rounded-md border border-line bg-white p-2">
                    <img src="{{ $brand->logoUrl() }}" alt="{{ $brand->name }} logo" class="max-h-12 max-w-full object-contain">
                </div>
            </x-slot:icon>
        @endif
    </x-store.page-hero>

    <div class="bg-white">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
            <x-store.product-listing :products="$products" :filters="$filters" :action="route('brands.show', $brand)">
                <x-slot:sidebar>
                    <x-store.product-filters :filters="$filters" :action="route('brands.show', $brand)" :categories="$categories" />
                </x-slot:sidebar>
            </x-store.product-listing>
        </div>
    </div>
</x-layouts.store>
