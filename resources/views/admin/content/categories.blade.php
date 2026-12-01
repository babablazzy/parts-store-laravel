<x-layouts.admin title="Blog categories" subtitle="Group articles by topic. Category pages appear in search results once they contain an article."
    :breadcrumbs="[['label' => 'Blog', 'url' => route('admin.content.posts.index')], ['label' => 'Categories']]">
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_22rem]">
        <div class="space-y-4">
            @forelse ($categories as $category)
                <form method="POST" action="{{ route('admin.content.categories.update', $category) }}" class="rounded-2xl border border-line bg-white p-5 shadow-card">
                    @csrf @method('PUT')
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.input name="name" :id="'name-'.$category->id" label="Name" :value="$category->name" required />
                        <x-ui.input name="slug" :id="'slug-'.$category->id" label="Slug" :value="$category->slug" />
                        <div class="sm:col-span-2"><x-ui.input name="description" :id="'description-'.$category->id" label="Introduction" :value="$category->description" maxlength="500" /></div>
                        <x-ui.input name="seo_title" :id="'seo-'.$category->id" label="SEO title" :value="$category->seo_title" maxlength="70" />
                        <x-ui.input name="meta_description" :id="'meta-'.$category->id" label="Meta description" :value="$category->meta_description" maxlength="160" />
                    </div>
                    <div class="mt-4 flex items-center justify-between">
                        <span class="text-xs text-muted">{{ $category->posts_count }} {{ str('article')->plural($category->posts_count) }}</span>
                        <x-ui.button type="submit" size="sm" variant="secondary">Save</x-ui.button>
                    </div>
                </form>
            @empty
                <x-ui.empty-state icon="filter" title="No categories yet" />
            @endforelse
        </div>

        <aside>
            <x-admin.form-section title="Add a category" icon="plus">
                <form method="POST" action="{{ route('admin.content.categories.store') }}" class="space-y-3">
                    @csrf
                    <x-ui.input name="name" id="new-name" label="Name *" required placeholder="Troubleshooting" />
                    <x-ui.input name="description" id="new-description" label="Introduction" maxlength="500" />
                    <x-ui.button type="submit" class="w-full">Add category</x-ui.button>
                </form>
            </x-admin.form-section>
        </aside>
    </div>
</x-layouts.admin>
