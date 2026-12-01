@props(['color' => 'slate', 'dot' => false])

@php
    $colors = [
        'slate' => ['bg-slate-100 text-ink-800 ring-line', 'bg-slate-500'],
        'brand' => ['bg-brand-50 text-brand-700 ring-brand-200', 'bg-brand-500'],
        'electric' => ['bg-electric-50 text-electric-700 ring-electric-200', 'bg-electric-500'],
        'accent' => ['bg-accent-50 text-accent-800 ring-accent-200', 'bg-accent-500'],
        'green' => ['bg-emerald-50 text-emerald-700 ring-emerald-200', 'bg-emerald-500'],
        'amber' => ['bg-amber-50 text-amber-800 ring-amber-200', 'bg-amber-500'],
        'red' => ['bg-red-50 text-red-700 ring-red-200', 'bg-red-500'],
        // Kept for older status colours; rendered in the brand palette to avoid extra accent colours.
        'violet' => ['bg-brand-50 text-brand-800 ring-brand-200', 'bg-brand-600'],
        'solid' => ['bg-ink-900 text-white ring-ink-900', 'bg-white'],
    ];
    [$badgeClasses, $dotClasses] = $colors[$color] ?? $colors['slate'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded px-2 py-0.5 text-xs font-medium ring-1 ring-inset '.$badgeClasses]) }}>
    @if ($dot)
        <span class="size-1.5 rounded-full {{ $dotClasses }}" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
