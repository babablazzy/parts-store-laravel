{{-- Layout for information and policy pages: coloured banner, breadcrumbs and readable content width. --}}
@props(['title', 'description', 'intro' => null, 'draft' => false])

<x-layouts.store :title="$title" :description="$description">
    <x-store.page-hero :title="$title" :breadcrumbs="[['label' => $title]]" :description="$intro" />

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        @if ($draft)
            @env('local')
                <x-ui.alert type="warning" title="Draft content" class="mb-8 max-w-3xl">
                    This page contains starter policy text. Review it with the business owner before launch. This notice only appears in the local environment.
                </x-ui.alert>
            @endenv
        @endif

        {{-- Text written in Admin → Pages for pages that keep their built-in parts (Contact, FAQ). --}}
        @if (($cmsPage = view()->shared('cmsPage')) !== null)
            <div class="prose-store mb-10">{!! $cmsPage->html() !!}</div>
        @endif

        {{ $slot }}
    </div>
</x-layouts.store>
