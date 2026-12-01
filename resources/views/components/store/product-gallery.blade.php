@props(['images', 'productName'])

@php
    $slides = $images->map(fn ($image) => ['src' => $image->src(), 'alt' => $image->alt_text ?? $productName])->values();
@endphp

<div x-data="{ active: 0, slides: @js($slides) }" {{ $attributes->merge(['class' => 'flex flex-col gap-3']) }}>
    <div class="relative aspect-square overflow-hidden rounded-md border border-line bg-white">
        @forelse ($slides as $index => $slide)
            <img src="{{ $slide['src'] }}" alt="{{ $slide['alt'] }}" width="800" height="800"
                @if ($index > 0) loading="lazy" x-cloak @endif
                x-show="active === {{ $index }}"
                class="size-full object-contain p-6">
        @empty
            <div class="flex size-full flex-col items-center justify-center gap-2 bg-surface text-muted">
                <x-icon name="cube" class="size-14" />
                <p class="text-sm">No image available</p>
            </div>
        @endforelse

        @if ($slides->count() > 1)
            <button type="button" x-on:click="active = (active - 1 + slides.length) % slides.length"
                class="absolute top-1/2 left-3 flex size-10 -translate-y-1/2 items-center justify-center rounded-md border border-line bg-white text-ink-800 shadow-card hover:bg-surface">
                <span class="sr-only">Previous image</span>
                <x-icon name="chevron-left" class="size-5" />
            </button>
            <button type="button" x-on:click="active = (active + 1) % slides.length"
                class="absolute top-1/2 right-3 flex size-10 -translate-y-1/2 items-center justify-center rounded-md border border-line bg-white text-ink-800 shadow-card hover:bg-surface">
                <span class="sr-only">Next image</span>
                <x-icon name="chevron-right" class="size-5" />
            </button>
        @endif
    </div>

    @if ($slides->count() > 1)
        <ul class="grid grid-cols-5 gap-2" aria-label="Product images">
            @foreach ($slides as $index => $slide)
                <li>
                    <button type="button" x-on:click="active = {{ $index }}"
                        class="aspect-square w-full overflow-hidden rounded-md border bg-white p-1 transition-colors"
                        :class="active === {{ $index }} ? 'border-brand-600 ring-1 ring-brand-600' : 'border-line hover:border-ink-700/40'"
                        :aria-current="active === {{ $index }} ? 'true' : 'false'">
                        <span class="sr-only">Show image {{ $index + 1 }}</span>
                        <img src="{{ $slide['src'] }}" alt="" loading="lazy" class="size-full object-contain">
                    </button>
                </li>
            @endforeach
        </ul>
    @endif
</div>
