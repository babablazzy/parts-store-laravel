@php
    $articleSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => str($post->title)->limit(110)->toString(),
        'description' => $post->seoDescriptionText(),
        'image' => $post->featured_image_url ? [$post->featured_image_url] : null,
        'datePublished' => $post->published_at?->toIso8601String(),
        'dateModified' => $post->updated_at->toIso8601String(),
        'author' => ['@type' => $post->author_name || $post->author ? 'Person' : 'Organization', 'name' => $post->authorName()],
        'publisher' => ['@type' => 'Organization', 'name' => config('store.name'), 'url' => route('home')],
        'mainEntityOfPage' => route('blog.show', $post),
    ]);
    $breadcrumbs = [['label' => 'Blog', 'url' => route('blog.index')]];
    if ($post->category) {
        $breadcrumbs[] = ['label' => $post->category->name, 'url' => route('blog.category', $post->category)];
    }
    $breadcrumbs[] = ['label' => $post->title];
@endphp

<x-layouts.store :title="$post->seoTitleText()" :description="$post->seoDescriptionText()" :canonical="route('blog.show', $post)"
    :image="$post->featured_image_url" type="article" :robots="$isPreview ? 'noindex, nofollow' : null">
    @unless ($isPreview)
        @push('structured-data')
            <script type="application/ld+json">@json($articleSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
        @endpush
    @endunless

    <x-store.page-hero :title="$post->title" :breadcrumbs="$breadcrumbs" :description="$post->excerpt" :eyebrow="$post->category?->name ?? 'Blog'" />

    <div class="bg-surface">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-8 sm:px-6 sm:py-10 lg:grid-cols-[1fr_18rem] lg:px-8">
            <div class="min-w-0">
                @if ($isPreview)
                    <x-ui.alert type="warning" class="mb-6" title="Preview">
                        {{ $post->isScheduled() ? 'Scheduled for '.$post->published_at->format('j M Y, g:i a').'.' : 'This draft is only visible to staff.' }}
                    </x-ui.alert>
                @endif

                <article class="rounded-2xl border border-line bg-white p-5 shadow-card sm:p-8">
                    <p class="mb-6 text-sm text-muted">
                        By {{ $post->authorName() }} · {{ $post->published_at?->format('j F Y') ?? 'Not published' }} · {{ $post->reading_minutes }} min read
                    </p>
                    @if ($post->featured_image_url)
                        <img src="{{ $post->featured_image_url }}" alt="{{ $post->featured_image_alt ?? '' }}" class="mb-8 w-full rounded-2xl object-cover" width="1200" height="675" fetchpriority="high">
                    @endif
                    <div class="prose-store max-w-none">{!! $post->html() !!}</div>

                    @if ($post->tags->isNotEmpty())
                        <ul class="mt-8 flex flex-wrap gap-2 border-t border-line pt-5" aria-label="Tags">
                            @foreach ($post->tags as $tag)
                                <li><a href="{{ route('blog.tag', $tag) }}" class="rounded-full bg-surface px-3 py-1 text-xs font-semibold text-muted ring-1 ring-line hover:text-brand-700">#{{ $tag->name }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                </article>

                @if ($post->products->isNotEmpty())
                    <section class="mt-8" aria-labelledby="mentioned-parts">
                        <h2 id="mentioned-parts" class="mb-4 text-xl font-semibold text-ink-900">Parts mentioned in this guide</h2>
                        <x-store.product-grid :products="$post->products" :columns="3" />
                    </section>
                @endif
            </div>

            <aside class="space-y-5">
                <div class="rounded-2xl border border-line bg-white p-5 shadow-card">
                    <p class="font-semibold text-ink-900">Not sure which part you need?</p>
                    <p class="mt-1 text-sm text-muted">Send us your TV model or the number printed on the board and we'll check it for you.</p>
                    <x-ui.button :href="route('pages.contact')" size="sm" class="mt-3 w-full">Ask our team</x-ui.button>
                </div>
                @if ($related->isNotEmpty())
                    <nav aria-label="Related articles" class="rounded-2xl border border-line bg-white p-5 shadow-card">
                        <p class="font-semibold text-ink-900">Related guides</p>
                        <ul class="mt-3 space-y-3">
                            @foreach ($related as $item)
                                <li>
                                    <a href="{{ route('blog.show', $item) }}" class="text-sm font-semibold text-ink-900 hover:text-brand-700">{{ $item->title }}</a>
                                    <span class="block text-xs text-muted">{{ $item->reading_minutes }} min read</span>
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.store>
