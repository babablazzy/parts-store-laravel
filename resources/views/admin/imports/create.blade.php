<x-layouts.admin title="Import and export" subtitle="Bulk-create or update products from a CSV file, or download the full catalogue.">
    @if ($summary = session('import_summary'))
        <x-ui.alert type="success" title="Import complete" class="mb-6">
            {{ $summary['created'] }} created · {{ $summary['updated'] }} updated · {{ $summary['skipped'] }} skipped (invalid)
        </x-ui.alert>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-admin.form-section title="Import products" icon="arrow-path" class="lg:col-span-2" description="Step 1 of 2: upload a file. Nothing is saved until you confirm the preview.">
            <form method="POST" action="{{ route('admin.imports.preview') }}" enctype="multipart/form-data" class="space-y-5">
                @csrf
                <x-ui.file-input name="file" label="CSV file" accept=".csv,text/csv" hint="Up to 5 MB and 2,000 rows. Brands, categories and product types must already exist (matched by name or slug)." />

                <fieldset>
                    <legend class="text-sm font-medium text-ink-800">When a SKU already exists</legend>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        <label class="flex cursor-pointer gap-3 rounded-xl p-3 ring-1 ring-line has-checked:bg-brand-50 has-checked:ring-brand-300">
                            <input type="radio" name="mode" value="create_only" @checked(old('mode', 'create_only') === 'create_only') class="mt-1 accent-brand-600">
                            <span><span class="block text-sm font-semibold">Only create new products</span><span class="block text-xs text-muted">Rows with an existing SKU are reported as errors.</span></span>
                        </label>
                        <label class="flex cursor-pointer gap-3 rounded-xl p-3 ring-1 ring-line has-checked:bg-accent-50 has-checked:ring-accent-300">
                            <input type="radio" name="mode" value="update_existing" @checked(old('mode') === 'update_existing') class="mt-1 accent-accent-600">
                            <span><span class="block text-sm font-semibold">Update existing products</span><span class="block text-xs text-muted">Existing SKUs are updated with the values in the file. Blank cells are left unchanged.</span></span>
                        </label>
                    </div>
                </fieldset>

                <x-ui.button type="submit" icon="search">Upload and preview</x-ui.button>
            </form>
        </x-admin.form-section>

        <div class="space-y-6">
            <section class="rounded-2xl border border-line bg-white p-5 shadow-card">
                <h2 class="font-bold">CSV template</h2>
                <p class="mt-1 text-sm text-muted">Columns: <span class="font-mono text-xs">{{ implode(', ', App\Services\Import\ProductCsvColumns::IMPORT) }}</span>. Required: <span class="font-mono text-xs">{{ implode(', ', App\Services\Import\ProductCsvColumns::REQUIRED) }}</span>.</p>
                <x-ui.button :href="route('admin.imports.template')" variant="secondary" size="sm" class="mt-4">Download template</x-ui.button>
            </section>
            <section class="rounded-2xl border border-line bg-white p-5 shadow-card">
                <h2 class="font-bold">Export catalogue</h2>
                <p class="mt-1 text-sm text-muted">Every product as CSV, in the same layout as the template (plus sale price, slug and last update).</p>
                <x-ui.button :href="route('admin.exports.products')" size="sm" class="mt-4" icon="arrow-path">Export all products</x-ui.button>
            </section>
        </div>
    </div>
</x-layouts.admin>
