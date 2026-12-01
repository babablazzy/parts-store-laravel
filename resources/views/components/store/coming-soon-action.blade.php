{{--
    A control for a feature that is not available yet. It never pretends to work:
    clicking it explains that the feature is coming soon.
--}}
@props(['message', 'label' => null, 'icon' => null, 'iconClass' => 'size-6'])

<button type="button"
    x-data
    x-on:click="$dispatch('toast', { message: @js($message), type: 'info' })"
    title="{{ $message }}"
    {{ $attributes }}>
    @if ($icon)
        <x-icon :name="$icon" :class="$iconClass" />
    @endif
    @if ($label)
        <span>{{ $label }}</span>
    @endif
    {{ $slot }}
</button>
