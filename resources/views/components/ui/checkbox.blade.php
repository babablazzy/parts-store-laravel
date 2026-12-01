@props([
    'name',
    'label',
    'value' => '1',
    'id' => null,
    'checked' => false,
])

@php
    $id ??= str($name)->replace(['[', ']'], '-')->trim('-').'-'.str($value)->slug();
@endphp

<label for="{{ $id }}" class="group flex cursor-pointer items-center gap-2.5 text-sm text-ink-800">
    <input type="checkbox" name="{{ $name }}" id="{{ $id }}" value="{{ $value }}" @checked($checked)
        {{ $attributes->merge(['class' => 'size-4 rounded border-ink-700/30 accent-brand-600 focus-visible:outline-brand-500']) }}>
    <span class="group-hover:text-ink-900">{{ $label }}</span>
    {{ $slot }}
</label>
