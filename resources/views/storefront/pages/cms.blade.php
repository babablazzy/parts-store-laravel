{{-- A page written in Admin → Pages. The body is Markdown rendered by SafeMarkdown (HTML escaped). --}}
<x-layouts.store :title="$page->seo_title ?: $page->title" :description="$page->meta_description ?: ($page->excerpt ?: str(strip_tags($page->html()))->squish()->limit(155))"
    :canonical="$page->url()" :image="$page->featured_image_url">
    <x-store.page-hero :title="$page->title" :breadcrumbs="[['label' => $page->title]]" :description="$page->excerpt" />

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        @if ($page->featured_image_url)
            <img src="{{ $page->featured_image_url }}" alt="{{ $page->featured_image_alt ?? '' }}" class="mb-8 max-h-96 w-full max-w-3xl rounded-2xl object-cover" fetchpriority="high">
        @endif
        <article class="prose-store max-w-3xl">{!! $page->html() !!}</article>
        <p class="mt-10 max-w-3xl text-xs text-muted">Last updated {{ $page->updated_at->format('j F Y') }}</p>
    </div>
</x-layouts.store>
