@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'icon' => null,
])

@php
    // One primary action colour (brand blue). "accent" is kept as an alias of primary for older markup.
    $variants = [
        'primary' => 'bg-brand-600 text-white shadow-sm hover:bg-brand-700 active:bg-brand-800 disabled:bg-slate-300 disabled:text-white disabled:shadow-none',
        'accent' => 'bg-brand-600 text-white shadow-sm hover:bg-brand-700 active:bg-brand-800 disabled:bg-slate-300 disabled:text-white disabled:shadow-none',
        'secondary' => 'bg-white text-ink-900 border border-line shadow-sm hover:bg-surface hover:border-slate-300 disabled:text-muted',
        'dark' => 'bg-ink-900 text-white shadow-sm hover:bg-ink-800 disabled:bg-slate-400',
        'light' => 'bg-white/10 text-white border border-white/25 hover:bg-white/20',
        'ghost' => 'text-ink-800 hover:bg-surface hover:text-brand-700 disabled:text-muted',
        'danger' => 'bg-red-600 text-white shadow-sm hover:bg-red-700 disabled:bg-red-300',
    ];

    $sizes = [
        'sm' => 'h-9 gap-1.5 rounded-md px-3 text-sm',
        'md' => 'h-10 gap-2 rounded-md px-4 text-sm',
        'lg' => 'h-12 gap-2 rounded-md px-6 text-base',
    ];

    $classes = 'inline-flex items-center justify-center font-semibold whitespace-nowrap transition-colors duration-150 disabled:cursor-not-allowed '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-icon :name="$icon" class="size-4" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-icon :name="$icon" class="size-4" />@endif
        {{ $slot }}
    </button>
@endif
