<x-layouts.admin :title="$product->name" :subtitle="'SKU '.$product->sku.($product->mpn ? ' · MPN '.$product->mpn : '')"
    :breadcrumbs="[['label' => 'Products', 'url' => route('admin.products.index')], ['label' => 'Stock & history']]">
    <x-slot:actions>
        @can('update', $product)
            <x-ui.button :href="route('admin.products.edit', $product)" icon="info">Edit product</x-ui.button>
        @endcan
    </x-slot:actions>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <section class="grid gap-4 sm:grid-cols-3">
                <x-admin.stat-card label="In stock" :value="number_format($product->stock_quantity)" icon="cube" :tone="match ($product->stockStatus()->value) { 'in_stock' => 'green', 'low_stock' => 'amber', 'backorder' => 'violet', default => 'red' }" :hint="$product->stockStatus()->label()" />
                <x-admin.stat-card label="Price" :value="$product->formattedPrice()" icon="bolt" :hint="$product->isOnSale() ? 'On sale (was '.$product->formattedRegularPrice().')' : null" />
                <x-admin.stat-card label="Stock value (cost)" :value="$product->cost_price !== null ? App\Support\Money::format((float) $product->cost_price * $product->stock_quantity, $product->currency) : '—'" icon="star" tone="slate" :hint="$product->cost_price === null ? 'No cost price set' : null" />
            </section>

            <section class="rounded-2xl border border-line bg-white shadow-card" aria-labelledby="history-heading">
                <header class="border-b border-line px-5 py-4">
                    <h2 id="history-heading" class="font-bold">Stock history</h2>
                    <p class="text-sm text-muted">Every stock change, newest first.</p>
                </header>
                @if ($movements->isEmpty())
                    <p class="p-5 text-sm text-muted">No stock movements have been recorded for this product yet.</p>
                @else
                    <div class="relative overflow-x-auto">
                        <table class="min-w-full divide-y divide-line text-sm">
                            <thead class="bg-surface text-left text-xs font-semibold tracking-wide text-muted uppercase">
                                <tr>
                                    <th scope="col" class="px-5 py-3">Date</th>
                                    <th scope="col" class="px-3 py-3">Type</th>
                                    <th scope="col" class="px-3 py-3 text-right">Change</th>
                                    <th scope="col" class="px-3 py-3 text-right">Before → after</th>
                                    <th scope="col" class="px-3 py-3">Reason</th>
                                    <th scope="col" class="px-5 py-3">By</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($movements as $movement)
                                    <tr>
                                        <td class="px-5 py-3 whitespace-nowrap text-muted">{{ $movement->created_at->format('j M Y, H:i') }}</td>
                                        <td class="px-3 py-3"><x-ui.badge :color="match ($movement->type->direction()) { 1 => 'green', -1 => 'red', default => 'brand' }">{{ $movement->type->label() }}</x-ui.badge></td>
                                        <td @class(['px-3 py-3 text-right font-semibold tabular-nums', 'text-emerald-700' => $movement->quantity_change > 0, 'text-red-600' => $movement->quantity_change < 0])>
                                            {{ $movement->quantity_change > 0 ? '+' : '' }}{{ $movement->quantity_change }}
                                        </td>
                                        <td class="px-3 py-3 text-right whitespace-nowrap text-muted tabular-nums">{{ $movement->previous_quantity }} → <span class="font-semibold text-ink-900">{{ $movement->new_quantity }}</span></td>
                                        <td class="px-3 py-3 text-muted">{{ $movement->reason ?? '—' }}</td>
                                        <td class="px-5 py-3 text-muted">{{ $movement->user?->name ?? 'System' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="px-5 pb-5"><x-ui.pagination :paginator="$movements" class="mt-4" /></div>
                @endif
            </section>
        </div>

        <aside class="space-y-6">
            @can('adjustInventory', $product)
                <section id="adjust-stock" class="scroll-mt-24 rounded-2xl border border-line bg-white p-5 shadow-card" aria-labelledby="adjust-heading">
                    <h2 id="adjust-heading" class="font-bold">Adjust stock</h2>
                    <p class="mt-1 text-sm text-muted">Changes are recorded in the stock history with your name.</p>
                    <form method="POST" action="{{ route('admin.products.inventory-adjustments.store', $product) }}" class="mt-4 space-y-4" x-data="{ type: @js(old('type', 'stock_addition')) }">
                        @csrf
                        <div class="flex flex-col gap-1.5">
                            <label for="type" class="text-sm font-medium text-ink-800">Adjustment type</label>
                            <select id="type" name="type" x-model="type" class="h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm focus:border-brand-500 focus:outline-none">
                                @foreach ($adjustmentTypes as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <x-ui.input name="quantity" type="number" min="0" label="Quantity" required />
                            <p class="mt-1 text-xs text-muted" x-text="type === 'correction' ? 'Enter the correct total stock after counting.' : (type === 'stock_addition' ? 'Units to add.' : 'Units to remove.')"></p>
                        </div>
                        <x-ui.textarea name="reason" label="Reason" rows="2" required placeholder="e.g. Received supplier delivery #1042" />
                        <x-ui.button type="submit" class="w-full">Record adjustment</x-ui.button>
                    </form>
                </section>
            @endcan

            <section class="rounded-2xl border border-line bg-white p-5 text-sm shadow-card">
                <h2 class="font-bold">Details</h2>
                <dl class="mt-3 space-y-2">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Status</dt><dd><x-ui.badge :color="$product->status->badgeColor()">{{ $product->status->label() }}</x-ui.badge></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Type</dt><dd class="text-right">{{ $product->product_type_label }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Category</dt><dd class="text-right">{{ $product->category?->name }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Brand</dt><dd class="text-right">{{ $product->brand?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Low stock at</dt><dd>{{ $product->low_stock_threshold ?? config('store.low_stock_threshold').' (default)' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Backorders</dt><dd>{{ $product->allow_backorders ? 'Allowed' : 'Not allowed' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Specifications</dt><dd>{{ $product->specifications->count() }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Images</dt><dd>{{ $product->images->count() }}</dd></div>
                </dl>
            </section>
        </aside>
    </div>
</x-layouts.admin>
