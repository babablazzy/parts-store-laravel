<x-layouts.store title="Page not found" description="The page you were looking for could not be found." robots="noindex, follow">
    <div class="bg-surface">
        <div class="mx-auto max-w-2xl px-4 py-16 text-center sm:py-24">
            <p class="text-sm font-medium text-muted">Error 404</p>
            <h1 class="mt-3 text-2xl font-semibold text-ink-900 sm:text-3xl">We couldn't find that page</h1>
            <p class="mt-3 text-muted">The link may be old or mistyped. Search for the part number or model you need instead.</p>
            <x-ui.search-bar class="mx-auto mt-8 max-w-xl" input-id="not-found-search" />
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <x-ui.button :href="route('shop')">Browse all parts</x-ui.button>
                <x-ui.button :href="route('pages.contact')" variant="secondary">Ask us to find it</x-ui.button>
            </div>
        </div>
    </div>
</x-layouts.store>
