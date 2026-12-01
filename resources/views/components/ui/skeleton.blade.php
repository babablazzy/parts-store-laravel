{{-- Loading placeholder. Variants: "line" (default), "product-card", or pass your own sizing classes. --}}
@props(['variant' => 'line'])

@if ($variant === 'product-card')
    <div {{ $attributes->merge(['class' => 'animate-pulse rounded-(--radius-card) border border-line bg-white p-3']) }} aria-hidden="true">
        <div class="aspect-square rounded bg-surface"></div>
        <div class="mt-4 h-3 w-1/3 rounded bg-surface"></div>
        <div class="mt-2 h-4 w-5/6 rounded bg-surface"></div>
        <div class="mt-2 h-4 w-2/3 rounded bg-surface"></div>
        <div class="mt-4 h-5 w-1/4 rounded bg-surface"></div>
    </div>
@else
    <div {{ $attributes->merge(['class' => 'h-4 w-full animate-pulse rounded bg-surface']) }} aria-hidden="true"></div>
@endif
