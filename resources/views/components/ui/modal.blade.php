{{--
    Open with: $dispatch('open-modal', 'modal-name')   Close with: $dispatch('close-modal', 'modal-name')
--}}
@props(['name', 'title' => null, 'maxWidth' => 'lg'])

@php
    $widths = ['sm' => 'sm:max-w-sm', 'md' => 'sm:max-w-md', 'lg' => 'sm:max-w-lg', 'xl' => 'sm:max-w-xl', '2xl' => 'sm:max-w-2xl'];
@endphp

<div x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === @js($name)) open = true"
    x-on:close-modal.window="if ($event.detail === @js($name)) open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open" x-cloak
    class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center"
    role="dialog" aria-modal="true" @if ($title) aria-labelledby="modal-{{ $name }}-title" @endif>
    <div x-show="open" x-transition.opacity class="fixed inset-0 bg-ink-950/50" x-on:click="open = false"></div>

    <div x-show="open" x-effect="document.body.classList.toggle('overflow-hidden', open)"
        x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
        {{ $attributes->merge(['class' => 'relative w-full rounded-(--radius-card) bg-white p-6 shadow-xl '.($widths[$maxWidth] ?? $widths['lg'])]) }}>
        <div class="mb-4 flex items-start justify-between gap-4">
            @if ($title)
                <h2 id="modal-{{ $name }}-title" class="text-lg font-semibold text-ink-900">{{ $title }}</h2>
            @endif
            <button type="button" x-on:click="open = false" class="-m-1 ml-auto rounded-md p-1 text-muted hover:bg-surface hover:text-ink-900">
                <span class="sr-only">Close</span>
                <x-icon name="x" />
            </button>
        </div>
        {{ $slot }}
    </div>
</div>
