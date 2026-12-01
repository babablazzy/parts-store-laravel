@props(['name', 'label' => null, 'id' => null, 'hint' => null, 'multiple' => false, 'accept' => 'image/jpeg,image/png,image/webp'])

@php
    $id ??= str($name)->replace(['[', ']'], '');
    $errorKey = str_replace(['[', ']'], ['.', ''], rtrim($name, '[]'));
    $hasError = $errors->has($errorKey) || $errors->has("{$errorKey}.*");
@endphp

<div class="flex flex-col gap-1.5">
    @if ($label)
        <label for="{{ $id }}" class="text-sm font-medium text-ink-900">{{ $label }}</label>
    @endif
    <input type="file" name="{{ $name }}" id="{{ $id }}" accept="{{ $accept }}" @if ($multiple) multiple @endif
        {{ $attributes->class([
            'block w-full cursor-pointer rounded-md border border-dashed bg-surface p-2 text-sm text-ink-800 file:mr-3 file:cursor-pointer file:rounded file:border-0 file:bg-brand-600 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-brand-700',
            'border-red-400' => $hasError,
            'border-slate-300' => ! $hasError,
        ]) }}>
    @if ($hasError)
        <p class="text-sm text-red-600">{{ $errors->first($errorKey) ?: $errors->first("{$errorKey}.*") }}</p>
    @elseif ($hint)
        <p class="text-sm text-muted">{{ $hint }}</p>
    @endif
</div>
