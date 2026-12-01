@php
    $breadcrumbs = array_values(array_filter([
        ['label' => 'Shop', 'url' => route('shop')],
        $category->parent ? ['label' => $category->parent->name, 'url' => route('categories.show', $category->parent)] : null,
        ['label' => $category->name],
    ]));
    $page = $products->currentPage();
@endphp

<x-layouts.store
    :title="$category->seoTitle().($page > 1 ? ' — Page '.$page : '')"
    :description="$category->seoDescription()"
    :canonical="$page > 1 ? route('categories.show', [$category, 'page' => $page]) : route('categories.show', $category)"
    :robots="$filters->isNarrowed() ? 'noindex, follow' : null">

    <x-store.page-hero :title="$category->name" :breadcrumbs="$breadcrumbs" :description="$category->description">

        @if ($category->children->isNotEmpty())
            <ul class="scrollbar-none -mx-4 mt-5 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:flex-wrap sm:px-0" aria-label="Sub-categories">
                @foreach ($category->children as $child)
                    <li class="shrink-0">
                        <a href="{{ route('categories.show', $child) }}" class="inline-flex h-8 items-center rounded-md border border-line bg-white px-3 text-sm text-ink-800 hover:border-ink-700/30 hover:text-brand-700">
                            {{ $child->name }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-store.page-hero>

    <div class="bg-white">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
            <x-store.product-listing :products="$products" :filters="$filters" :action="route('categories.show', $category)">
                <x-slot:sidebar>
                    <x-store.product-filters :filters="$filters" :action="route('categories.show', $category)" :brands="$brands" />
                </x-slot:sidebar>
            </x-store.product-listing>
        </div>
    </div>
</x-layouts.store>
