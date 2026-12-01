@props([
    'name',
    'label' => null,
    'id' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
])

@php
    $id ??= $name;
    $hasError = $errors->has($name);
    $current = (string) old($name, $selected);
@endphp

<div class="flex flex-col gap-1.5">
    @if ($label)
        <label for="{{ $id }}" class="text-sm font-medium text-ink-900">{{ $label }}</label>
    @endif

    <div class="relative">
        <select name="{{ $name }}" id="{{ $id }}"
            @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
            {{ $attributes->class([
                'h-11 w-full appearance-none rounded-md border bg-white pr-9 pl-3 text-base sm:text-sm text-ink-900 shadow-[inset_0_1px_2px_rgb(16_24_40/0.06)] focus:outline-none focus:ring-2',
                'border-red-400 focus:ring-red-500/20' => $hasError,
                'border-ink-700/25 focus:border-brand-600 focus:ring-brand-600/20' => ! $hasError,
            ]) }}>
            @if ($placeholder)
                <option value="">{{ $placeholder }}</option>
            @endif
            @foreach ($options as $value => $text)
                <option value="{{ $value }}" @selected($current === (string) $value)>{{ $text }}</option>
            @endforeach
        </select>
        <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted" />
    </div>

    @if ($hasError)
        <p id="{{ $id }}-error" class="text-sm text-red-600">{{ $errors->first($name) }}</p>
    @endif
</div>
