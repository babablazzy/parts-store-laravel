@php
    $sortLink = function (string $column) use ($filters): string {
        $isCurrent = ($filters['sort'] ?? 'updated') === $column;
        $direction = $isCurrent && ($filters['direction'] ?? 'desc') === 'desc' ? 'asc' : 'desc';

        return route('admin.products.index', [...$filters, 'sort' => $column, 'direction' => $direction]);
    };
    $sortIndicator = fn (string $column): string => ($filters['sort'] ?? 'updated') === $column ? (($filters['direction'] ?? 'desc') === 'asc' ? '↑' : '↓') : '';
    $activeFilterCount = collect($filters)->except(['q', 'sort', 'direction'])->filter(fn ($value) => filled($value))->count();
@endphp

<x-layouts.admin title="Products" :subtitle="number_format($products->total()).' '.str('product')->plural($products->total()).' in the catalogue'">
    <x-slot:actions>
        @can('import-export-products')
            <x-ui.button :href="route('admin.exports.products')" variant="secondary" icon="arrow-path">Export CSV</x-ui.button>
        @endcan
        @can('create', App\Models\Product::class)
            <x-ui.button :href="route('admin.products.create')" icon="plus">New product</x-ui.button>
        @endcan
    </x-slot:actions>

    {{-- Search and filters --}}
    <form method="GET" action="{{ route('admin.products.index') }}" x-data="{ open: {{ $activeFilterCount > 0 ? 'true' : 'false' }} }"
        class="mb-5 rounded-2xl border border-line bg-white p-4 shadow-card">
        <div class="flex flex-col gap-3 sm:flex-row">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4.5 -translate-y-1/2 text-muted" />
                <label for="product-search" class="sr-only">Search products</label>
                <input id="product-search" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search name, SKU or MPN"
                    class="h-11 w-full rounded-xl border border-line bg-surface pr-3 pl-10 text-sm focus:border-brand-400 focus:bg-white focus:ring-4 focus:ring-brand-500/10 focus:outline-none">
            </div>
            <div class="flex gap-2">
                <x-ui.button type="button" variant="secondary" icon="filter" x-on:click="open = ! open">
                    Filters @if ($activeFilterCount)<span class="rounded-full bg-accent-500 px-1.5 text-xs text-white">{{ $activeFilterCount }}</span>@endif
                </x-ui.button>
                <x-ui.button type="submit">Search</x-ui.button>
            </div>
        </div>

        <div x-show="open" x-cloak class="mt-4 grid gap-4 border-t border-line pt-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-ui.select name="category_id" label="Category" :options="$categoryOptions" :selected="$filters['category_id'] ?? null" placeholder="All categories" />
            <x-ui.select name="brand_id" label="Brand" :options="$brandOptions" :selected="$filters['brand_id'] ?? null" placeholder="All brands" />
            <x-ui.select name="product_type_id" label="Product type" :options="$typeOptions" :selected="$filters['product_type_id'] ?? null" placeholder="All types" />
            <x-ui.select name="status" label="Status" :options="App\Enums\ProductStatus::options()" :selected="$filters['status'] ?? null" placeholder="Any status" />
            <x-ui.select name="stock" label="Stock" :options="App\Enums\StockStatus::options()" :selected="$filters['stock'] ?? null" placeholder="Any stock level" />
            <x-ui.input name="min_price" type="number" min="0" step="0.01" label="Min price" :value="$filters['min_price'] ?? null" />
            <x-ui.input name="max_price" type="number" min="0" step="0.01" label="Max price" :value="$filters['max_price'] ?? null" />
            <div class="flex items-end gap-2">
                <x-ui.button type="submit" class="flex-1">Apply</x-ui.button>
                <x-ui.button :href="route('admin.products.index')" variant="secondary">Reset</x-ui.button>
            </div>
        </div>
    </form>

    @if ($products->isEmpty())
        <x-ui.empty-state icon="cube" title="No products found" description="Try different filters, or add your first product.">
            @can('create', App\Models\Product::class)
                <x-ui.button :href="route('admin.products.create')" icon="plus">New product</x-ui.button>
            @endcan
        </x-ui.empty-state>
    @else
        <form method="POST" action="{{ route('admin.products.bulk') }}" id="bulk-form"
            x-data="{ selected: [], all: @js($products->pluck('id')), get allSelected() { return this.selected.length === this.all.length } }"
            x-on:submit="if ($el.querySelector('#bulk-action').value === 'delete' && ! confirm('Permanently delete the selected products? This cannot be undone.')) $event.preventDefault()">
            @csrf

            <div x-show="selected.length" x-cloak class="mb-3 flex flex-wrap items-center gap-3 rounded-2xl bg-ink-900 px-4 py-3 text-white shadow-lift">
                <span class="text-sm font-semibold"><span x-text="selected.length"></span> selected</span>
                <label for="bulk-action" class="sr-only">Bulk action</label>
                <select id="bulk-action" name="action" class="h-9 rounded-lg border-0 bg-white/10 px-3 text-sm text-white ring-1 ring-white/20 focus:ring-electric-400 [&>option]:text-ink-900">
                    @foreach (App\Http\Requests\Admin\BulkProductActionRequest::ACTIONS as $value => $label)
                        @if ($value !== 'delete' || auth()->user()->can('delete-products'))
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endif
                    @endforeach
                </select>
                <x-ui.button type="submit" variant="accent" size="sm">Apply</x-ui.button>
                <button type="button" x-on:click="selected = []" class="ml-auto text-sm text-slate-300 hover:text-white">Clear</button>
            </div>

            <div class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
                <div class="relative overflow-x-auto">
                    <table class="min-w-full divide-y divide-line text-sm">
                        <thead class="bg-surface text-left text-xs font-semibold tracking-wide text-muted uppercase">
                            <tr>
                                <th scope="col" class="w-10 px-4 py-3">
                                    <label class="sr-only" for="select-all">Select all</label>
                                    <input id="select-all" type="checkbox" class="size-4 rounded accent-brand-600" :checked="allSelected" x-on:change="selected = $el.checked ? [...all] : []">
                                </th>
                                <th scope="col" class="px-3 py-3"><a href="{{ $sortLink('name') }}" class="hover:text-ink-900">Product {{ $sortIndicator('name') }}</a></th>
                                <th scope="col" class="px-3 py-3"><a href="{{ $sortLink('sku') }}" class="hover:text-ink-900">SKU / MPN {{ $sortIndicator('sku') }}</a></th>
                                <th scope="col" class="hidden px-3 py-3 lg:table-cell">Brand / Category</th>
                                <th scope="col" class="px-3 py-3 text-right"><a href="{{ $sortLink('price') }}" class="hover:text-ink-900">Price {{ $sortIndicator('price') }}</a></th>
                                <th scope="col" class="px-3 py-3 text-right"><a href="{{ $sortLink('stock') }}" class="hover:text-ink-900">Stock {{ $sortIndicator('stock') }}</a></th>
                                <th scope="col" class="px-3 py-3">Status</th>
                                <th scope="col" class="hidden px-3 py-3 xl:table-cell"><a href="{{ $sortLink('updated') }}" class="hover:text-ink-900">Updated {{ $sortIndicator('updated') }}</a></th>
                                <th scope="col" class="px-4 py-3 text-right"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($products as $product)
                                <tr class="transition hover:bg-brand-50/40" :class="selected.includes({{ $product->id }}) && 'bg-brand-50/60'">
                                    <td class="px-4 py-3">
                                        <label class="sr-only" for="select-{{ $product->id }}">Select {{ $product->name }}</label>
                                        <input id="select-{{ $product->id }}" type="checkbox" name="ids[]" value="{{ $product->id }}" x-model.number="selected" class="size-4 rounded accent-brand-600">
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="flex items-center gap-3">
                                            <x-admin.product-thumb :product="$product" />
                                            <div class="min-w-0">
                                                <a href="{{ route('admin.products.edit', $product) }}" class="line-clamp-2 max-w-xs font-semibold text-ink-900 hover:text-brand-700">{{ $product->name }}</a>
                                                <p class="text-xs text-muted">{{ $product->productType?->name ?? 'No type' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 font-mono text-xs">
                                        <p class="font-semibold text-ink-900">{{ $product->sku }}</p>
                                        <p class="text-muted">{{ $product->mpn ?? '—' }}</p>
                                    </td>
                                    <td class="hidden px-3 py-3 lg:table-cell">
                                        <p class="text-ink-800">{{ $product->brand?->name ?? '—' }}</p>
                                        <p class="text-xs text-muted">{{ $product->category?->name }}</p>
                                    </td>
                                    <td class="px-3 py-3 text-right whitespace-nowrap tabular-nums">
                                        <p class="font-semibold text-ink-900">{{ $product->formattedPrice() }}</p>
                                        @if ($product->isOnSale())
                                            <p class="text-xs text-muted line-through">{{ $product->formattedRegularPrice() }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-right">
                                        <x-ui.badge :color="$product->stockStatus()->badgeColor()" dot>{{ $product->stock_quantity }}</x-ui.badge>
                                    </td>
                                    <td class="px-3 py-3">
                                        <x-ui.badge :color="$product->status->badgeColor()">{{ $product->status->label() }}</x-ui.badge>
                                        @if ($product->is_featured)
                                            <x-ui.badge color="violet" class="mt-1">Featured</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="hidden px-3 py-3 text-xs whitespace-nowrap text-muted xl:table-cell">{{ $product->updated_at->diffForHumans() }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <x-ui.dropdown align="right" width="w-52">
                                            <x-slot:trigger>
                                                <button type="button" class="rounded-lg px-2.5 py-1.5 text-muted hover:bg-surface hover:text-ink-900" aria-label="Actions for {{ $product->name }}">•••</button>
                                            </x-slot:trigger>
                                            <a href="{{ route('admin.products.edit', $product) }}" class="block rounded-lg px-3 py-2 text-left text-sm hover:bg-surface">Edit</a>
                                            <a href="{{ route('admin.products.show', $product) }}" class="block rounded-lg px-3 py-2 text-left text-sm hover:bg-surface">Stock &amp; history</a>
                                            @if ($product->isPublished())
                                                <a href="{{ route('products.show', $product) }}" target="_blank" rel="noopener" class="block rounded-lg px-3 py-2 text-left text-sm hover:bg-surface">View in store ↗</a>
                                            @endif
                                            <div class="my-1 h-px bg-slate-100"></div>
                                            @foreach ([['active', 'Publish'], ['draft', 'Move to draft'], ['archived', 'Archive']] as [$status, $label])
                                                @if ($product->status->value !== $status)
                                                    <button type="submit" form="status-{{ $product->id }}-{{ $status }}" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-surface">{{ $status === 'draft' && $product->status->value === 'archived' ? 'Restore to draft' : $label }}</button>
                                                @endif
                                            @endforeach
                                            <button type="submit" form="duplicate-{{ $product->id }}" class="block w-full rounded-lg px-3 py-2 text-left text-sm hover:bg-surface">Duplicate</button>
                                            @can('delete', $product)
                                                <button type="submit" form="delete-{{ $product->id }}" class="block w-full rounded-lg px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50">Delete</button>
                                            @endcan
                                        </x-ui.dropdown>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </form>

        {{-- Row action forms live outside the bulk form; buttons reference them by id. --}}
        @foreach ($products as $product)
            @foreach (['active', 'draft', 'archived'] as $status)
                <form id="status-{{ $product->id }}-{{ $status }}" method="POST" action="{{ route('admin.products.status', $product) }}" class="hidden">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="{{ $status }}">
                </form>
            @endforeach
            <form id="duplicate-{{ $product->id }}" method="POST" action="{{ route('admin.products.duplicate', $product) }}" class="hidden">@csrf</form>
            <form id="delete-{{ $product->id }}" method="POST" action="{{ route('admin.products.destroy', $product) }}" class="hidden"
                x-data x-on:submit="if (! confirm({{ Js::from("Permanently delete {$product->name}? This cannot be undone.") }})) $event.preventDefault()">
                @csrf @method('DELETE')
            </form>
        @endforeach

        <x-ui.pagination :paginator="$products" />
    @endif
</x-layouts.admin>
