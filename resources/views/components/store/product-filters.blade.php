{{--
    Filter sidebar for product listings. Pass $categories and/or $brands to show
    those filter groups; omit them on pages already scoped to one category or brand.
--}}
@props(['filters', 'action', 'categories' => null, 'brands' => null])

<form method="GET" action="{{ $action }}" {{ $attributes->merge(['class' => 'flex flex-col gap-5']) }}>
    @if (filled($filters->search))
        <input type="hidden" name="q" value="{{ $filters->search }}">
    @endif
    <input type="hidden" name="sort" value="{{ $filters->sort->value }}">

    @if ($categories?->isNotEmpty())
        <fieldset>
            <legend class="text-sm font-semibold text-ink-900">Category</legend>
            <div class="mt-3 flex flex-col gap-2">
                @foreach ($categories as $category)
                    <x-ui.checkbox name="category[]" :value="$category->slug" :label="$category->name" :checked="in_array($category->slug, $filters->categorySlugs, true)" class="font-medium" />
                    @foreach ($category->children as $child)
                        <x-ui.checkbox name="category[]" :value="$child->slug" :label="$child->name" :checked="in_array($child->slug, $filters->categorySlugs, true)" class="ml-5" />
                    @endforeach
                @endforeach
            </div>
        </fieldset>
    @endif

    @if ($brands?->isNotEmpty())
        <fieldset class="border-t border-line pt-5">
            <legend class="sr-only">Brand</legend>
            <p class="text-sm font-semibold text-ink-900" aria-hidden="true">Brand</p>
            <div class="mt-3 flex flex-col gap-2">
                @foreach ($brands as $brand)
                    <x-ui.checkbox name="brand[]" :value="$brand->slug" :label="$brand->name" :checked="in_array($brand->slug, $filters->brandSlugs, true)" />
                @endforeach
            </div>
        </fieldset>
    @endif

    <fieldset class="border-t border-line pt-5">
        <legend class="sr-only">Price ({{ config('store.currency') }})</legend>
        <p class="text-sm font-semibold text-ink-900" aria-hidden="true">Price ({{ config('store.currency') }})</p>
        <div class="mt-3 grid grid-cols-2 gap-3">
            <x-ui.input name="min_price" type="number" min="0" step="100" inputmode="numeric" placeholder="Min" :value="$filters->minPrice" aria-label="Minimum price" />
            <x-ui.input name="max_price" type="number" min="0" step="100" inputmode="numeric" placeholder="Max" :value="$filters->maxPrice" aria-label="Maximum price" />
        </div>
    </fieldset>

    <fieldset class="border-t border-line pt-5">
        <legend class="sr-only">Availability</legend>
        <p class="text-sm font-semibold text-ink-900" aria-hidden="true">Availability</p>
        <div class="mt-3">
            <x-ui.checkbox name="in_stock" value="1" label="In stock only" :checked="$filters->inStockOnly" />
        </div>
    </fieldset>

    <div class="flex gap-2 border-t border-line pt-5">
        <x-ui.button type="submit" class="flex-1">Apply filters</x-ui.button>
        <x-ui.button variant="secondary" :href="$action">Reset</x-ui.button>
    </div>
</form>
