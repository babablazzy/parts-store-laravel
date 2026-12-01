<x-layouts.admin title="Blog" subtitle="Repair guides and articles.">
    <x-slot:actions>
        <x-ui.button :href="route('admin.content.categories.index')" variant="secondary">Categories</x-ui.button>
        <x-ui.button :href="route('admin.content.posts.create')" icon="plus">New article</x-ui.button>
    </x-slot:actions>

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach (['' => 'All', 'published' => 'Published', 'scheduled' => 'Scheduled', 'draft' => 'Drafts'] as $value => $label)
            <a href="{{ route('admin.content.posts.index', array_filter(['status' => $value])) }}" @class(['rounded-full px-3.5 py-1.5 text-sm font-semibold', 'bg-ink-900 text-white' => $status === $value, 'bg-white text-muted ring-1 ring-line' => $status !== $value])>{{ $label }}</a>
        @endforeach
    </div>

    @if ($posts->isEmpty())
        <x-ui.empty-state icon="info" title="No articles here" description="Write guides that answer real repair questions and link to the parts they mention." />
    @else
        <div class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
            <ul class="divide-y divide-line">
                @foreach ($posts as $post)
                    <li>
                        <a href="{{ route('admin.content.posts.edit', $post) }}" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 hover:bg-brand-50/40">
                            <span class="min-w-0">
                                <span class="block truncate font-semibold text-ink-900">{{ $post->title }}</span>
                                <span class="text-xs text-muted">{{ $post->category?->name ?? 'Uncategorised' }} · updated {{ $post->updated_at->diffForHumans() }}</span>
                            </span>
                            @if ($post->isScheduled())
                                <x-ui.badge color="violet">Scheduled {{ $post->published_at->format('j M, H:i') }}</x-ui.badge>
                            @elseif ($post->isLive())
                                <x-ui.badge color="green">Published {{ $post->published_at->format('j M Y') }}</x-ui.badge>
                            @else
                                <x-ui.badge color="amber">Draft</x-ui.badge>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
        <x-ui.pagination :paginator="$posts" />
    @endif
</x-layouts.admin>
