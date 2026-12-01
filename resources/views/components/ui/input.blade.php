@props([
    'name',
    'label' => null,
    'type' => 'text',
    'id' => null,
    'value' => null,
    'hint' => null,
])

@php
    $id ??= $name;
    $errorKey = str_replace(['[', ']'], ['.', ''], $name);
    $hasError = $errors->has($errorKey);
@endphp

<div class="flex flex-col gap-1.5">
    @if ($label)
        <label for="{{ $id }}" class="text-sm font-medium text-ink-900">{{ $label }}</label>
    @endif

    <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" value="{{ old($errorKey, $value) }}"
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif
        {{ $attributes->class([
            'h-10 w-full rounded-md border bg-white px-3 text-base sm:text-sm text-ink-900 placeholder:text-muted shadow-[inset_0_1px_2px_rgb(16_24_40/0.06)] transition-colors focus:outline-none focus:ring-2 disabled:bg-slate-100 disabled:text-muted',
            'border-red-400 focus:border-red-500 focus:ring-red-500/20' => $hasError,
            'border-ink-700/25 focus:border-brand-600 focus:ring-brand-600/20' => ! $hasError,
        ]) }}>

    @if ($hasError)
        <p id="{{ $id }}-error" class="text-sm text-red-600">{{ $errors->first($errorKey) }}</p>
    @elseif ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-muted">{{ $hint }}</p>
    @endif
</div>
