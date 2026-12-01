@php($isEdit = $category->exists)

<x-layouts.admin :title="$isEdit ? 'Edit category' : 'New category'" :subtitle="$isEdit ? $category->name : null"
    :breadcrumbs="[['label' => 'Categories', 'url' => route('admin.categories.index')], ['label' => $isEdit ? 'Edit' : 'New']]">

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_22rem]">
        <form method="POST" enctype="multipart/form-data" action="{{ $isEdit ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="space-y-6">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            <x-admin.form-section title="Category details" icon="filter">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.input name="name" label="Name *" :value="$category->name" required maxlength="255" />
                    <x-ui.input name="slug" label="Slug" :value="$category->slug" hint="Leave blank to generate from the name." />
                    <x-ui.select name="parent_id" label="Parent category" :options="$parentOptions" :selected="$category->parent_id" placeholder="None (top level)" />
                    <x-ui.select name="status" label="Status" :options="App\Enums\RecordStatus::formOptions()" :selected="$category->status?->value === 'archived' ? 'inactive' : $category->status?->value" />
                    <x-ui.input name="sort_order" type="number" min="0" label="Sort order" :value="$category->sort_order ?? 0" />
                    <div class="sm:col-span-2"><x-ui.textarea name="description" label="Description" :value="$category->description" rows="3" /></div>
                </div>
            </x-admin.form-section>

            <x-admin.form-section title="Image" icon="grid">
                @if ($category->imageUrl())
                    <div class="flex items-center gap-4">
                        <img src="{{ $category->imageUrl() }}" alt="" class="size-20 rounded-xl object-cover ring-1 ring-line">
                        <x-ui.checkbox name="remove_image" label="Remove current image" />
                    </div>
                @endif
                <x-ui.file-input name="image" label="Upload image" hint="JPG, PNG or WebP, up to 4 MB." />
            </x-admin.form-section>

            <x-admin.form-section title="SEO" icon="search">
                <x-ui.input name="seo_title" label="SEO title" :value="$category->seo_title" maxlength="70" />
                <x-ui.textarea name="meta_description" label="Meta description" :value="$category->meta_description" rows="2" maxlength="320" />
            </x-admin.form-section>

            <x-ui.button type="submit" size="lg">{{ $isEdit ? 'Save category' : 'Create category' }}</x-ui.button>
        </form>

        @if ($isEdit)
            <aside>
                <section class="rounded-2xl border border-red-200 bg-red-50/50 p-5" aria-labelledby="delete-heading">
                    <h2 id="delete-heading" class="font-bold text-red-800">Delete category</h2>
                    <p class="mt-1 text-sm text-red-900/80">
                        @if ($category->products_count > 0)
                            This category has {{ $category->products_count }} {{ str('product')->plural($category->products_count) }}. Choose where to move them.
                        @else
                            This category has no products.
                        @endif
                        Sub-categories move up one level.
                    </p>
                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="mt-4 space-y-3"
                        x-data x-on:submit="if (! confirm('Delete this category permanently?')) $event.preventDefault()">
                        @csrf @method('DELETE')
                        @if ($category->products_count > 0)
                            <x-ui.select name="reassign_to" label="Move products to" :options="$reassignOptions" placeholder="Choose a category…" required />
                        @endif
                        <x-ui.button type="submit" variant="danger" class="w-full">Delete category</x-ui.button>
                    </form>
                </section>
            </aside>
        @endif
    </div>
</x-layouts.admin>
