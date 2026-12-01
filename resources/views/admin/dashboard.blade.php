<x-layouts.admin title="Dashboard" subtitle="Your catalogue at a glance. Sales figures will appear once ordering launches.">
    <x-slot:actions>
        @can('create', App\Models\Product::class)
            <x-ui.button :href="route('admin.products.create')" icon="plus">New product</x-ui.button>
        @endcan
    </x-slot:actions>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-admin.stat-card label="Total products" :value="number_format($stats['total'])" icon="cube" :href="route('admin.products.index')" />
        <x-admin.stat-card label="Published" :value="number_format($stats['active'])" icon="check-circle" tone="green" :href="route('admin.products.index', ['status' => 'active'])" />
        <x-admin.stat-card label="Drafts" :value="number_format($stats['draft'])" icon="info" tone="amber" :href="route('admin.products.index', ['status' => 'draft'])" />
        <x-admin.stat-card label="Out of stock" :value="number_format($stats['out_of_stock'])" icon="x-circle" tone="red" :href="route('admin.products.index', ['stock' => 'out_of_stock'])" />
        <x-admin.stat-card label="Low stock" :value="number_format($stats['low_stock'])" icon="warning" tone="amber" :href="route('admin.products.index', ['stock' => 'low_stock'])" />
        <x-admin.stat-card label="Categories" :value="number_format($stats['categories'])" icon="filter" tone="violet" :href="auth()->user()->can('manage-catalogue-structure') ? route('admin.categories.index') : null" />
        <x-admin.stat-card label="Brands" :value="number_format($stats['brands'])" icon="star" tone="violet" :href="auth()->user()->can('manage-catalogue-structure') ? route('admin.brands.index') : null" />
        <x-admin.stat-card label="Inventory value (cost)" :value="App\Support\Money::format($stats['inventory_value'])" icon="bolt" tone="slate"
            :hint="$stats['products_without_cost'] > 0 ? $stats['products_without_cost'].' in-stock products have no cost price and are not counted' : 'All in-stock products have a cost price'" />
    </div>

    <div class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-3">
        <section class="rounded-2xl border border-line bg-white shadow-card xl:col-span-2" aria-labelledby="low-stock-heading">
            <header class="flex items-center justify-between border-b border-line px-5 py-4">
                <h2 id="low-stock-heading" class="flex items-center gap-2 font-bold"><span class="size-2 rounded-full bg-amber-500"></span>Low and out of stock</h2>
                <a href="{{ route('admin.products.index', ['stock' => 'low_stock']) }}" class="text-sm font-semibold text-brand-700 hover:text-brand-800">View all</a>
            </header>
            @if ($lowStockProducts->isEmpty())
                <p class="p-6 text-sm text-muted">Every product is comfortably in stock.</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($lowStockProducts as $product)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <x-admin.product-thumb :product="$product" />
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('admin.products.show', $product) }}" class="block truncate text-sm font-semibold text-ink-900 hover:text-brand-700">{{ $product->name }}</a>
                                <p class="font-mono text-xs text-muted">{{ $product->sku }}</p>
                            </div>
                            <x-ui.badge :color="$product->stockStatus()->badgeColor()">{{ $product->stock_quantity }} left</x-ui.badge>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="rounded-2xl border border-line bg-white p-5 shadow-card" aria-labelledby="quick-actions-heading">
            <h2 id="quick-actions-heading" class="font-semibold text-ink-900">Quick actions</h2>
            <div class="mt-4 grid gap-2">
                @can('create', App\Models\Product::class)
                    <a href="{{ route('admin.products.create') }}" class="flex items-center gap-3 rounded-md border border-line px-3 py-2.5 text-sm font-medium text-ink-900 hover:bg-surface"><x-icon name="plus" class="size-5 text-muted" /> Add a product</a>
                @endcan
                @can('manage-catalogue-structure')
                    <a href="{{ route('admin.product-types.create') }}" class="flex items-center gap-3 rounded-md border border-line px-3 py-2.5 text-sm font-medium text-ink-900 hover:bg-surface"><x-icon name="cpu" class="size-5 text-muted" /> Define a product type</a>
                    <a href="{{ route('admin.categories.create') }}" class="flex items-center gap-3 rounded-md border border-line px-3 py-2.5 text-sm font-medium text-ink-900 hover:bg-surface"><x-icon name="filter" class="size-5 text-muted" /> Add a category</a>
                @endcan
                @can('import-export-products')
                    <a href="{{ route('admin.imports.create') }}" class="flex items-center gap-3 rounded-md border border-line px-3 py-2.5 text-sm font-medium text-ink-900 hover:bg-surface"><x-icon name="arrow-path" class="size-5 text-muted" /> Import products from CSV</a>
                @endcan
            </div>
        </section>
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        @foreach (['Recently added' => $recentProducts, 'Recently updated' => $recentlyUpdated] as $heading => $list)
            <section class="rounded-2xl border border-line bg-white shadow-card">
                <h2 class="border-b border-line px-5 py-4 font-bold">{{ $heading }}</h2>
                <ul class="divide-y divide-line">
                    @forelse ($list as $product)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <x-admin.product-thumb :product="$product" />
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('admin.products.edit', $product) }}" class="block truncate text-sm font-semibold text-ink-900 hover:text-brand-700">{{ $product->name }}</a>
                                <p class="text-xs text-muted">{{ ($heading === 'Recently added' ? $product->created_at : $product->updated_at)->diffForHumans() }}</p>
                            </div>
                            <x-ui.badge :color="$product->status->badgeColor()">{{ $product->status->label() }}</x-ui.badge>
                        </li>
                    @empty
                        <li class="p-5 text-sm text-muted">No products yet.</li>
                    @endforelse
                </ul>
            </section>
        @endforeach
    </div>
</x-layouts.admin>
