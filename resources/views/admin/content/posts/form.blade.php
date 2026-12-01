@php
    $isEdit = $post->exists;
    $selectedProducts = array_map('intval', (array) old('product_ids', $isEdit ? $post->products->pluck('id')->all() : []));
    $tagText = old('tags', $isEdit ? $post->tags->pluck('name')->implode(', ') : '');
@endphp

<x-layouts.admin :title="$isEdit ? 'Edit article' : 'New article'" :subtitle="$post->title"
    :breadcrumbs="[['label' => 'Blog', 'url' => route('admin.content.posts.index')], ['label' => $isEdit ? 'Edit' : 'New']]">
    @if ($isEdit)
        <x-slot:actions>
            <x-ui.button :href="route('blog.show', $post)" variant="secondary" target="_blank">{{ $post->isLive() ? 'View article' : 'Preview' }}</x-ui.button>
        </x-slot:actions>
    @endif

    <form method="POST" enctype="multipart/form-data" action="{{ $isEdit ? route('admin.content.posts.update', $post) : route('admin.content.posts.store') }}" class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_22rem]">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="min-w-0 space-y-6">
            <x-admin.form-section title="Article" icon="info">
                <div class="grid gap-5">
                    <x-ui.input name="title" label="Title *" :value="$post->title" required maxlength="200" placeholder="How to identify a faulty TV power board" />
                    <x-ui.input name="slug" label="Slug" :value="$post->slug" hint="Leave blank to use the title. Changing it later breaks existing links." />
                    <x-ui.textarea name="excerpt" label="Summary" :value="$post->excerpt" rows="2" maxlength="300" />
                </div>
            </x-admin.form-section>

            <x-admin.form-section title="Content" icon="cube">
                <x-admin.markdown-editor name="body" :value="$post->body" required />
            </x-admin.form-section>

            <x-admin.form-section title="Parts mentioned" icon="cart" description="Shown under the article so readers can buy the parts it discusses (up to 12).">
                <select name="product_ids[]" multiple size="8" class="w-full rounded-xl border border-slate-300 p-2 text-sm" aria-label="Products">
                    @foreach ($products as $id => $label)
                        <option value="{{ $id }}" @selected(in_array($id, $selectedProducts, true))>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-muted">Hold Ctrl (or ⌘) to choose several.</p>
                @error('product_ids')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </x-admin.form-section>

            <x-admin.form-section title="Search engines" icon="search" description="Leave blank to use the title and summary.">
                <x-ui.input name="seo_title" label="SEO title" :value="$post->seo_title" maxlength="70" />
                <x-ui.textarea name="meta_description" label="Meta description" :value="$post->meta_description" rows="2" maxlength="160" />
            </x-admin.form-section>
        </div>

        <aside class="space-y-6">
            <x-admin.form-section title="Publishing" icon="clock">
                <x-ui.select name="status" label="Status" :options="['draft' => 'Draft', 'published' => 'Published']" :selected="$post->status?->value" />
                <x-ui.input name="published_at" type="datetime-local" label="Publish date" :value="$post->published_at?->format('Y-m-d\TH:i')" hint="A future date schedules the article." />
                <x-ui.select name="blog_category_id" label="Category" :options="$categories->all()" :selected="$post->blog_category_id" placeholder="None" />
                <x-ui.input name="tags" label="Tags" :value="$tagText" hint="Comma separated, e.g. backlight, LG, troubleshooting" />
                <x-ui.input name="author_name" label="Author name" :value="$post->author_name" hint="Leave blank to use your name." />
                <x-ui.button type="submit" class="w-full">Save article</x-ui.button>
            </x-admin.form-section>

            <x-admin.form-section title="Featured image" icon="grid">
                @if ($post->featured_image_url)
                    <img src="{{ $post->featured_image_url }}" alt="" class="mb-3 rounded-xl">
                    <x-ui.checkbox name="remove_featured_image" label="Remove image" />
                @endif
                <x-ui.file-input name="featured_image" label="Upload image" hint="JPG, PNG or WebP up to 4 MB, ideally 1200 × 675." accept="image/jpeg,image/png,image/webp" />
                <x-ui.input name="featured_image_alt" label="Image description (alt text)" :value="$post->featured_image_alt" maxlength="200" />
            </x-admin.form-section>
        </aside>
    </form>

    @if ($isEdit)
        <form method="POST" action="{{ route('admin.content.posts.destroy', $post) }}" class="mt-6" x-data="{ sure: false }">
            @csrf @method('DELETE')
            <label class="flex items-center gap-2 text-sm text-red-900"><input type="checkbox" x-model="sure" class="accent-red-600"> Delete this article permanently</label>
            <x-ui.button type="submit" variant="danger" size="sm" class="mt-2" x-bind:disabled="! sure">Delete article</x-ui.button>
        </form>
    @endif
</x-layouts.admin>
