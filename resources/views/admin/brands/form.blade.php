@php($isEdit = $brand->exists)

<x-layouts.admin :title="$isEdit ? 'Edit brand' : 'New brand'" :subtitle="$isEdit ? $brand->name : null"
    :breadcrumbs="[['label' => 'Brands', 'url' => route('admin.brands.index')], ['label' => $isEdit ? 'Edit' : 'New']]">

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_22rem]">
        <form method="POST" enctype="multipart/form-data" action="{{ $isEdit ? route('admin.brands.update', $brand) : route('admin.brands.store') }}" class="space-y-6">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            <x-admin.form-section title="Brand details" icon="star">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.input name="name" label="Name *" :value="$brand->name" required maxlength="255" />
                    <x-ui.input name="slug" label="Slug" :value="$brand->slug" hint="Leave blank to generate from the name." />
                    <x-ui.select name="status" label="Status" :options="App\Enums\RecordStatus::formOptions()" :selected="$brand->status?->value === 'archived' ? 'inactive' : $brand->status?->value" />
                    <div class="flex items-end pb-2">
                        <input type="hidden" name="is_featured" value="0">
                        <x-ui.checkbox name="is_featured" label="Feature on the homepage" :checked="old('is_featured', $brand->is_featured)" />
                    </div>
                    <div class="sm:col-span-2"><x-ui.textarea name="description" label="Description" :value="$brand->description" rows="3" /></div>
                </div>
            </x-admin.form-section>

            <x-admin.form-section title="Logo" icon="grid">
                @if ($brand->logoUrl())
                    <div class="flex items-center gap-4">
                        <img src="{{ $brand->logoUrl() }}" alt="" class="size-20 rounded-xl bg-surface object-contain p-2 ring-1 ring-line">
                        <x-ui.checkbox name="remove_logo" label="Remove current logo" />
                    </div>
                @endif
                <x-ui.file-input name="logo" label="Upload logo" hint="JPG, PNG or WebP, up to 2 MB. A square logo works best." />
            </x-admin.form-section>

            <x-admin.form-section title="SEO" icon="search">
                <x-ui.input name="seo_title" label="SEO title" :value="$brand->seo_title" maxlength="70" />
                <x-ui.textarea name="meta_description" label="Meta description" :value="$brand->meta_description" rows="2" maxlength="320" />
            </x-admin.form-section>

            <x-ui.button type="submit" size="lg">{{ $isEdit ? 'Save brand' : 'Create brand' }}</x-ui.button>
        </form>

        @if ($isEdit)
            <aside>
                <section class="rounded-2xl border border-red-200 bg-red-50/50 p-5" aria-labelledby="delete-heading">
                    <h2 id="delete-heading" class="font-bold text-red-800">Delete brand</h2>
                    <p class="mt-1 text-sm text-red-900/80">
                        @if ($brand->products_count > 0)
                            {{ $brand->products_count }} {{ str('product')->plural($brand->products_count) }} use this brand. Choose what happens to them.
                        @else
                            No products use this brand.
                        @endif
                    </p>
                    <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" class="mt-4 space-y-3"
                        x-data x-on:submit="if (! confirm('Delete this brand permanently?')) $event.preventDefault()">
                        @csrf @method('DELETE')
                        @if ($brand->products_count > 0)
                            <x-ui.select name="reassign_to" label="Products should" :options="['none' => 'Have no brand'] + $reassignOptions->map(fn ($name) => 'Move to '.$name)->all()" placeholder="Choose…" required />
                        @endif
                        <x-ui.button type="submit" variant="danger" class="w-full">Delete brand</x-ui.button>
                    </form>
                </section>
            </aside>
        @endif
    </div>
</x-layouts.admin>
