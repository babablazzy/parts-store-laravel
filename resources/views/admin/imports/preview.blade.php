<x-layouts.admin title="Review import" subtitle="Step 2 of 2: check every row, then confirm."
    :breadcrumbs="[['label' => 'Import and export', 'url' => route('admin.imports.create')], ['label' => 'Preview']]">

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-admin.stat-card label="Rows" :value="count($rows)" icon="grid" />
        <x-admin.stat-card label="Ready to import" :value="$validCount" icon="check-circle" tone="green" />
        <x-admin.stat-card label="Invalid rows" :value="$invalidCount" icon="x-circle" :tone="$invalidCount ? 'red' : 'slate'" />
    </div>

    <form method="POST" action="{{ route('admin.imports.store') }}" class="mb-6 flex flex-wrap items-center gap-4 rounded-2xl border border-line bg-white p-4 shadow-card">
        @csrf
        @if ($invalidCount > 0)
            <label class="flex items-center gap-2 text-sm font-medium text-red-700">
                <input type="checkbox" name="skip_invalid" value="1" required class="accent-red-600">
                Skip the {{ $invalidCount }} invalid {{ str('row')->plural($invalidCount) }} and import the rest
            </label>
        @endif
        <x-ui.button type="submit" :disabled="$validCount === 0" icon="check">Import {{ $validCount }} {{ str('product')->plural($validCount) }}</x-ui.button>
        <x-ui.button :href="route('admin.imports.create')" variant="secondary">Cancel</x-ui.button>
        <p class="text-xs text-muted">Mode: <span class="font-semibold">{{ $mode === 'update_existing' ? 'create new and update existing SKUs' : 'create new products only' }}</span></p>
    </form>

    <div class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
        <div class="relative overflow-x-auto">
            <table class="min-w-full divide-y divide-line text-sm">
                <thead class="bg-surface text-left text-xs font-semibold tracking-wide text-muted uppercase">
                    <tr>
                        <th scope="col" class="px-4 py-3">Line</th>
                        <th scope="col" class="px-3 py-3">Result</th>
                        <th scope="col" class="px-3 py-3">SKU</th>
                        <th scope="col" class="px-3 py-3">Name</th>
                        <th scope="col" class="px-3 py-3">Category / type</th>
                        <th scope="col" class="px-3 py-3 text-right">Price</th>
                        <th scope="col" class="px-3 py-3 text-right">Stock</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($rows as $row)
                        <tr @class(['bg-red-50/50' => $row['errors'] !== []])>
                            <td class="px-4 py-3 text-muted tabular-nums">{{ $row['line'] }}</td>
                            <td class="px-3 py-3">
                                @if ($row['errors'] !== [])
                                    <x-ui.badge color="red">Error</x-ui.badge>
                                    <ul class="mt-1 space-y-0.5 text-xs text-red-700">
                                        @foreach ($row['errors'] as $error)<li>{{ $error }}</li>@endforeach
                                    </ul>
                                @else
                                    <x-ui.badge :color="$row['action'] === 'update' ? 'accent' : 'green'">{{ $row['action'] === 'update' ? 'Update' : 'Create' }}</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-3 py-3 font-mono text-xs">{{ $row['data']['sku'] }}</td>
                            <td class="px-3 py-3">{{ $row['data']['name'] }}</td>
                            <td class="px-3 py-3 text-xs text-muted">{{ $row['data']['category'] }}<br>{{ $row['data']['product_type'] }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $row['data']['price'] }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $row['data']['stock_quantity'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.admin>
