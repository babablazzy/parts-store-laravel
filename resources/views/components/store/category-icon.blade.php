{{-- Neutral icon tile for a category: a monochrome glyph on a light grey square. --}}
@props(['category', 'size' => 'md'])

@php
    $sizes = [
        'sm' => ['size-9', 'size-4.5'],
        'md' => ['size-11', 'size-5.5'],
        'lg' => ['size-14', 'size-7'],
    ];
    [$boxClasses, $iconClasses] = $sizes[$size] ?? $sizes['md'];
@endphp

<span {{ $attributes->merge(['class' => "flex shrink-0 items-center justify-center rounded-md border border-line bg-surface text-ink-700 {$boxClasses}"]) }}>
    <x-icon :name="$category->iconName()" :class="$iconClasses" />
</span>
