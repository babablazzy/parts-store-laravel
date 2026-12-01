@props(['size' => 'md', 'inputId' => 'search', 'value' => null, 'placeholder' => 'Search part name, SKU, part number or brand'])

<form action="{{ route('shop') }}" method="GET" role="search"
    x-data="searchSuggestions({ query: @js($value ?? request('q', '')), endpoint: @js(route('search.suggestions')) })"
    x-on:click.outside="close()" x-on:keydown.escape="close()"
    {{ $attributes->merge(['class' => 'relative w-full']) }}>
    <label for="{{ $inputId }}" class="sr-only">Search products</label>
    <div class="relative flex">
        <x-icon name="search" @class([
            'pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted',
            'size-4.5' => $size !== 'lg',
            'size-5' => $size === 'lg',
        ]) />
        <input type="search" name="q" id="{{ $inputId }}" placeholder="{{ $placeholder }}" maxlength="100"
            enterkeyhint="search" autocomplete="off" role="combobox" aria-autocomplete="list"
            :aria-expanded="open.toString()" aria-controls="{{ $inputId }}-suggestions"
            x-model="query" x-on:input.debounce.250ms="fetchSuggestions()" x-on:focus="query.trim().length >= 2 && items.length && (open = true)"
            x-on:keydown.arrow-down.prevent="move(1)" x-on:keydown.arrow-up.prevent="move(-1)" x-on:keydown.enter="choose($event)"
            @class([
                'min-w-0 flex-1 rounded-l-md border border-r-0 border-ink-700/25 bg-white pl-10 text-ink-900 shadow-[inset_0_1px_2px_rgb(16_24_40/0.06)] transition-colors placeholder:text-muted focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none',
                'h-10 pr-3 text-sm' => $size !== 'lg',
                'h-12 pr-4 text-base' => $size === 'lg',
            ])>
        <button type="submit" @class([
            'inline-flex shrink-0 items-center justify-center rounded-r-md bg-brand-600 font-semibold text-white transition-colors hover:bg-brand-700 active:bg-brand-800',
            'h-10 w-11' => $size !== 'lg',
            'h-12 px-6 text-sm' => $size === 'lg',
        ])>
            @if ($size === 'lg')
                Search
            @else
                <span class="sr-only">Search</span>
                <x-icon name="search" class="size-4.5" />
            @endif
        </button>
    </div>

    {{-- Live suggestions --}}
    <div x-show="open" x-cloak id="{{ $inputId }}-suggestions" role="listbox"
        class="absolute inset-x-0 top-full z-50 mt-1 overflow-hidden rounded-md border border-line bg-white text-left shadow-lift">
        <template x-if="products.length === 0 && categories.length === 0">
            <p class="px-4 py-4 text-sm text-muted">No quick matches. Press Enter to search all products.</p>
        </template>
        <ul x-show="products.length" class="max-h-96 divide-y divide-line overflow-y-auto">
            <template x-for="(product, index) in products" :key="product.url">
                <li role="option" :aria-selected="(active === index).toString()">
                    <a :href="product.url" class="flex items-center gap-3 px-3 py-2" :class="active === index ? 'bg-brand-50' : 'hover:bg-surface'">
                        <span class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded border border-line bg-white">
                            <img x-show="product.image" :src="product.image" alt="" class="size-full object-contain p-0.5">
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-medium text-ink-900" x-text="product.name"></span>
                            <span class="block truncate text-xs text-muted" x-text="[product.brand, product.mpn ?? product.sku].filter(Boolean).join(' · ')"></span>
                        </span>
                        <span class="shrink-0 text-sm font-semibold text-ink-900 tabular-nums" x-text="product.price"></span>
                    </a>
                </li>
            </template>
        </ul>
        <div x-show="categories.length" class="border-t border-line py-1">
            <p class="px-3 pt-2 pb-1 text-xs font-medium text-muted">Categories</p>
            <template x-for="(category, index) in categories" :key="category.url">
                <a :href="category.url" class="block px-3 py-1.5 text-sm"
                    :class="active === products.length + index ? 'bg-brand-50 text-brand-800' : 'text-ink-800 hover:bg-surface'" x-text="category.name"></a>
            </template>
        </div>
        <button type="submit" class="block w-full border-t border-line px-3 py-2.5 text-left text-sm font-medium text-brand-700 hover:bg-surface">
            See all results for “<span x-text="query.trim()"></span>”
        </button>
    </div>
</form>
