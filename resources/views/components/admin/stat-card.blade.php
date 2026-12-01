@props(['label', 'value', 'icon', 'tone' => 'brand', 'href' => null, 'hint' => null])

@php
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'group flex items-center gap-4 rounded-md border border-line bg-white p-4 shadow-card transition-colors hover:border-ink-700/30']) }}>
    <span class="flex size-10 shrink-0 items-center justify-center rounded-md border border-line bg-surface text-ink-700">
        <x-icon :name="$icon" class="size-5" />
    </span>
    <span class="min-w-0">
        <span class="block text-sm text-muted">{{ $label }}</span>
        <span class="block text-xl leading-tight font-semibold break-words text-ink-900 tabular-nums">{{ $value }}</span>
        @if ($hint)
            <span class="block text-xs text-muted">{{ $hint }}</span>
        @endif
    </span>
</{{ $tag }}>
