@props([
    'name',
    'label' => null,
    'id' => null,
    'value' => null,
    'rows' => 4,
])

@php
    $id ??= $name;
    $hasError = $errors->has($name);
@endphp

<div class="flex flex-col gap-1.5">
    @if ($label)
        <label for="{{ $id }}" class="text-sm font-medium text-ink-900">{{ $label }}</label>
    @endif

    <textarea name="{{ $name }}" id="{{ $id }}" rows="{{ $rows }}"
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
        {{ $attributes->class([
            'w-full rounded-md border bg-white px-3 py-2.5 text-base sm:text-sm text-ink-900 placeholder:text-muted shadow-[inset_0_1px_2px_rgb(16_24_40/0.06)] focus:outline-none focus:ring-2 disabled:bg-slate-100 disabled:text-muted',
            'border-red-400 focus:ring-red-500/20' => $hasError,
            'border-ink-700/25 focus:border-brand-600 focus:ring-brand-600/20' => ! $hasError,
        ]) }}>{{ old($name, $value) }}</textarea>

    @if ($hasError)
        <p id="{{ $id }}-error" class="text-sm text-red-600">{{ $errors->first($name) }}</p>
    @endif
</div>
