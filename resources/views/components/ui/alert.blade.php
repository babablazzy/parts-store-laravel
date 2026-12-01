@props(['type' => 'info', 'title' => null, 'dismissible' => false])

@php
    $styles = [
        'info' => ['bg-brand-50 border-brand-200 text-brand-900', 'info', 'text-brand-600'],
        'success' => ['bg-emerald-50 border-emerald-200 text-emerald-900', 'check-circle', 'text-emerald-600'],
        'warning' => ['bg-amber-50 border-amber-200 text-amber-900', 'warning', 'text-amber-600'],
        'error' => ['bg-red-50 border-red-200 text-red-900', 'x-circle', 'text-red-600'],
    ];
    [$containerClasses, $icon, $iconColor] = $styles[$type] ?? $styles['info'];
@endphp

<div @if ($dismissible) x-data="{ show: true }" x-show="show" @endif
    role="{{ $type === 'error' ? 'alert' : 'status' }}"
    {{ $attributes->merge(['class' => "flex gap-3 rounded-md border p-4 text-sm {$containerClasses}"]) }}>
    <x-icon :name="$icon" class="mt-0.5 size-5 {{ $iconColor }}" />
    <div class="flex-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div @class(['mt-1' => $title])>{{ $slot }}</div>
    </div>
    @if ($dismissible)
        <button type="button" x-on:click="show = false" class="-m-1 h-fit rounded p-1 opacity-60 hover:opacity-100">
            <span class="sr-only">Dismiss</span>
            <x-icon name="x" class="size-4" />
        </button>
    @endif
</div>
