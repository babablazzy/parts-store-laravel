{{-- Page header for listing and information pages: breadcrumbs, title and an optional short description. --}}
@props(['title', 'breadcrumbs' => [], 'description' => null, 'eyebrow' => null])

<div class="border-b border-line bg-white">
    <div class="mx-auto max-w-7xl px-4 pt-4 pb-6 sm:px-6 sm:pb-8 lg:px-8">
        <x-ui.breadcrumbs :items="$breadcrumbs" />

        <div class="mt-4 flex items-start gap-4">
            @isset($icon)
                {{ $icon }}
            @endisset
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-ink-900 sm:text-3xl">{{ $title }}</h1>
                @if ($description)
                    <p class="mt-2 max-w-3xl text-sm leading-6 text-muted sm:text-base">{{ $description }}</p>
                @endif
            </div>
        </div>

        {{ $slot }}
    </div>
</div>
