@props(['align' => 'left', 'width' => 'w-56'])

<div x-data="{ open: false }" x-on:keydown.escape="open = false" x-on:click.outside="open = false" {{ $attributes->merge(['class' => 'relative']) }}>
    <div x-on:click="open = ! open" x-bind:aria-expanded="open.toString()">
        {{ $trigger }}
    </div>

    <div x-show="open" x-cloak
        x-transition:enter="transition ease-out duration-100" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
        @class([
            'absolute z-40 mt-1 rounded-md border border-line bg-white p-1 shadow-lift',
            $width,
            'left-0 origin-top-left' => $align === 'left',
            'right-0 origin-top-right' => $align === 'right',
        ])>
        {{ $slot }}
    </div>
</div>
