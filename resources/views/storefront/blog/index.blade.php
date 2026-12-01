@php
    $page = $posts->currentPage();
    $routeParams = fn (int $number) => array_filter(['page' => $number > 1 ? $number : null]);
    $canonical = match (true) {
        $context instanceof App\Models\BlogCategory => route('blog.category', [$context] + $routeParams($page)),
        $context instanceof App\Models\BlogTag => route('blog.tag', [$context] + $routeParams($page)),
        default => route('blog.index', $routeParams($page)),
    };
    $breadcrumbs = $context ? [['label' => 'Blog', 'url' => route('blog.index')], ['label' => $context->name]] : [['label' => 'Blog']];
@endphp

<x-layouts.store :title="($seoTitle ?? null ?: $heading).($page > 1 ? ' — Page '.$page : '')"
    :description="$seoDescription ?? null ?: ($intro ?: 'Electronics repair guides and spare-parts advice from '.config('store.name').'.')"
    :canonical="$canonical" :robots="($noindex ?? false) ? 'noindex, follow' : null">
    <x-store.page-hero :title="$heading" :breadcrumbs="$breadcrumbs" :description="$intro" eyebrow="Blog" />

    <div class="bg-surface">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            @if ($categories->isNotEmpty())
                <nav aria-label="Blog categories" class="scrollbar-none -mx-4 mb-6 flex gap-2 overflow-x-auto px-4">
                    <a href="{{ route('blog.index') }}" @class(['shrink-0 rounded-md border px-3 py-1.5 text-sm', 'border-brand-600 bg-brand-50 font-medium text-brand-800' => $context === null, 'border-line bg-white text-ink-800 hover:border-ink-700/30' => $context !== null])>All</a>
                    @foreach ($categories as $category)
                        @php($isCurrent = $context instanceof App\Models\BlogCategory && $context->is($category))
                        <a href="{{ route('blog.category', $category) }}" @class(['shrink-0 rounded-md border px-3 py-1.5 text-sm whitespace-nowrap', 'border-brand-600 bg-brand-50 font-medium text-brand-800' => $isCurrent, 'border-line bg-white text-ink-800 hover:border-ink-700/30' => ! $isCurrent])>{{ $category->name }}</a>
                    @endforeach
                </nav>
            @endif

            @if ($posts->isEmpty())
                <x-ui.empty-state icon="info" title="No articles yet" description="Our first repair guides are on the way. Meanwhile, search for a part or ask our team." >
                    <x-ui.button :href="route('shop')">Browse parts</x-ui.button>
                </x-ui.empty-state>
            @else
                <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($posts as $post)
                        <li>
                            <article class="group relative flex h-full flex-col overflow-hidden rounded-2xl border border-line bg-white shadow-card transition hover:shadow-lift">
                                <div class="aspect-[16/9] bg-surface">
                                    @if ($post->featured_image_url)
                                        <img src="{{ $post->featured_image_url }}" alt="{{ $post->featured_image_alt ?? '' }}" class="size-full object-cover" loading="lazy" width="640" height="360">
                                    @endif
                                </div>
                                <div class="flex flex-1 flex-col p-5">
                                    @if ($post->category)
                                        <p class="text-xs text-muted">{{ $post->category->name }}</p>
                                    @endif
                                    <h2 class="mt-1 text-lg leading-snug font-semibold text-ink-900 group-hover:text-brand-700">
                                        <a href="{{ route('blog.show', $post) }}" class="after:absolute after:inset-0">{{ $post->title }}</a>
                                    </h2>
                                    @if ($post->excerpt)
                                        <p class="mt-2 line-clamp-3 text-sm text-muted">{{ $post->excerpt }}</p>
                                    @endif
                                    <p class="mt-auto pt-4 text-xs text-muted">{{ $post->published_at->format('j M Y') }} · {{ $post->reading_minutes }} min read</p>
                                </div>
                            </article>
                        </li>
                    @endforeach
                </ul>
                <x-ui.pagination :paginator="$posts" />
            @endif
        </div>
    </div>
</x-layouts.store>
