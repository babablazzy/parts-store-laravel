<x-layouts.admin title="Pages" subtitle="Information pages. Built-in pages show their original text until you publish your own.">
    <x-slot:actions>
        <x-ui.button :href="route('admin.content.pages.create')" icon="plus">New page</x-ui.button>
    </x-slot:actions>

    <section class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
        <h2 class="border-b border-line px-5 py-3 font-bold">Built-in pages</h2>
        <ul class="divide-y divide-line">
            @foreach ($builtIn as $item)
                <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                    <span class="min-w-0">
                        <span class="block font-semibold text-ink-900">{{ $item['title'] }}</span>
                        <a href="{{ $item['url'] }}" target="_blank" class="text-xs text-muted hover:text-brand-700">{{ parse_url($item['url'], PHP_URL_PATH) }}</a>
                    </span>
                    <span class="flex items-center gap-2">
                        @if ($item['page'] === null)
                            <x-ui.badge color="slate">{{ $item['slug'] === 'warranty' ? 'Not published' : 'Built-in text' }}</x-ui.badge>
                            <x-ui.button :href="route('admin.content.pages.create', ['slug' => $item['slug']])" size="sm" variant="secondary">Write your own</x-ui.button>
                        @else
                            <x-ui.badge :color="$item['page']->isLive() ? 'green' : 'amber'">{{ $item['page']->isLive() ? 'Your text (live)' : 'Your text ('.$item['page']->status->label().')' }}</x-ui.badge>
                            <x-ui.button :href="route('admin.content.pages.edit', $item['page'])" size="sm" variant="secondary">Edit</x-ui.button>
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="mt-6 overflow-hidden rounded-2xl border border-line bg-white shadow-card">
        <h2 class="border-b border-line px-5 py-3 font-bold">Custom pages</h2>
        @forelse ($custom as $page)
            <a href="{{ route('admin.content.pages.edit', $page) }}" class="flex items-center justify-between gap-3 border-b border-line px-5 py-3 last:border-0 hover:bg-brand-50/40">
                <span><span class="block font-semibold text-ink-900">{{ $page->title }}</span><span class="text-xs text-muted">/pages/{{ $page->slug }}</span></span>
                <x-ui.badge :color="$page->isLive() ? 'green' : 'amber'">{{ $page->isLive() ? 'Live' : $page->status->label() }}</x-ui.badge>
            </a>
        @empty
            <p class="px-5 py-4 text-sm text-muted">No custom pages yet.</p>
        @endforelse
    </section>
</x-layouts.admin>
