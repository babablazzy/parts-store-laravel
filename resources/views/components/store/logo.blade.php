@props(['inverted' => false])

<a href="{{ route('home') }}" {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
    <span @class(['flex size-8 items-center justify-center rounded-md', 'bg-brand-600 text-white' => ! $inverted, 'bg-white text-brand-700' => $inverted])>
        <x-icon name="cpu" class="size-5" />
    </span>
    <span @class(['text-lg leading-none font-semibold tracking-tight', 'text-ink-900' => ! $inverted, 'text-white' => $inverted])>
        {{ config('store.name') }}
    </span>
</a>
