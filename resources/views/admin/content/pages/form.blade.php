@php
    $isEdit = $page->exists;
    $isBuiltIn = array_key_exists((string) $page->slug, App\Models\Page::BUILT_IN);
@endphp

<x-layouts.admin :title="$isEdit ? 'Edit page' : 'New page'" :subtitle="$page->title"
    :breadcrumbs="[['label' => 'Pages', 'url' => route('admin.content.pages.index')], ['label' => $isEdit ? 'Edit' : 'New']]">
    @if ($isEdit && $page->isLive())
        <x-slot:actions>
            <x-ui.button :href="$page->url()" variant="secondary" target="_blank">View page</x-ui.button>
        </x-slot:actions>
    @endif

    <form method="POST" enctype="multipart/form-data" action="{{ $isEdit ? route('admin.content.pages.update', $page) : route('admin.content.pages.store') }}" class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_22rem]">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="min-w-0 space-y-6">
            <x-admin.form-section title="Page" icon="info">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.input name="title" label="Title *" :value="$page->title" required maxlength="200" />
                    @if ($isBuiltIn)
                        <input type="hidden" name="slug" value="{{ $page->slug }}">
                        <x-ui.input name="slug_display" label="Address" :value="parse_url(route(App\Models\Page::BUILT_IN[$page->slug][0]), PHP_URL_PATH)" disabled />
                    @else
                        <x-ui.input name="slug" label="Slug" :value="$page->slug" hint="Lowercase words joined by dashes. Leave blank to use the title." />
                    @endif
                    <div class="sm:col-span-2"><x-ui.input name="excerpt" label="Introduction (shown under the title)" :value="$page->excerpt" maxlength="300" /></div>
                </div>
            </x-admin.form-section>

            <x-admin.form-section title="Content" icon="cube">
                <x-admin.markdown-editor name="body" :value="$page->body" />
            </x-admin.form-section>

            <x-admin.form-section title="Search engines" icon="search" description="Leave blank to use the title and introduction.">
                <x-ui.input name="seo_title" label="SEO title" :value="$page->seo_title" maxlength="70" />
                <x-ui.textarea name="meta_description" label="Meta description" :value="$page->meta_description" rows="2" maxlength="160" />
            </x-admin.form-section>
        </div>

        <aside class="space-y-6">
            <x-admin.form-section title="Publishing" icon="clock">
                <x-ui.select name="status" label="Status" :options="['draft' => 'Draft', 'published' => 'Published']" :selected="$page->status?->value" />
                <x-ui.input name="published_at" type="datetime-local" label="Publish date" :value="$page->published_at?->format('Y-m-d\TH:i')" hint="Leave blank to publish now." />
                <x-ui.button type="submit" class="w-full">Save page</x-ui.button>
            </x-admin.form-section>

            <x-admin.form-section title="Featured image" icon="grid">
                @if ($page->featured_image_url)
                    <img src="{{ $page->featured_image_url }}" alt="" class="mb-3 rounded-xl">
                    <x-ui.checkbox name="remove_featured_image" label="Remove image" />
                @endif
                <x-ui.file-input name="featured_image" label="Upload image" hint="JPG, PNG or WebP up to 4 MB." accept="image/jpeg,image/png,image/webp" />
                <x-ui.input name="featured_image_alt" label="Image description (alt text)" :value="$page->featured_image_alt" maxlength="200" />
            </x-admin.form-section>
        </aside>
    </form>

    @if ($isEdit)
        <form method="POST" action="{{ route('admin.content.pages.destroy', $page) }}" class="mt-6" x-data="{ sure: false }">
            @csrf @method('DELETE')
            <label class="flex items-center gap-2 text-sm text-red-900"><input type="checkbox" x-model="sure" class="accent-red-600"> {{ $isBuiltIn ? 'Remove my text and show the built-in page again' : 'Delete this page' }}</label>
            <x-ui.button type="submit" variant="danger" size="sm" class="mt-2" x-bind:disabled="! sure">{{ $isBuiltIn ? 'Restore built-in page' : 'Delete page' }}</x-ui.button>
        </form>
    @endif
</x-layouts.admin>
