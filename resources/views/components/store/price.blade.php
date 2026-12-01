@props(['product', 'size' => 'md'])

<p {{ $attributes->class([
    'flex flex-wrap items-baseline gap-x-2 font-semibold text-ink-900 tabular-nums',
    'text-base' => $size === 'sm',
    'text-lg' => $size === 'md',
    'text-2xl sm:text-3xl' => $size === 'lg',
]) }}>
    <span class="sr-only">{{ $product->isOnSale() ? 'Sale price:' : 'Price:' }}</span>
    <span>{{ $product->formattedPrice() }}</span>
    @if ($product->isOnSale())
        <span class="sr-only">Regular price:</span>
        <del @class(['font-normal text-muted', 'text-xs' => $size !== 'lg', 'text-base' => $size === 'lg'])>{{ $product->formattedRegularPrice() }}</del>
    @endif
</p>
