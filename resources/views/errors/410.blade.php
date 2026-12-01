<x-layouts.store title="No longer available" description="This item is no longer sold." robots="noindex, follow">
    <div class="bg-surface">
        <div class="mx-auto max-w-2xl px-4 py-16 text-center sm:py-24">
            <p class="text-sm font-medium text-muted">No longer available</p>
            <h1 class="mt-3 text-2xl font-semibold text-ink-900 sm:text-3xl">This item has been retired</h1>
            <p class="mt-3 text-muted">We no longer sell this part. Search for a replacement by part number or TV model, or ask us to source it.</p>
            <x-ui.search-bar class="mx-auto mt-8 max-w-xl" input-id="gone-search" />
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <x-ui.button :href="route('shop')">Browse all parts</x-ui.button>
                <x-ui.button :href="route('pages.contact')" variant="secondary">Ask us to find it</x-ui.button>
            </div>
        </div>
    </div>
</x-layouts.store>
