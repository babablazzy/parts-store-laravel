@props(['product', 'showQuantity' => false])

@php
    $status = $product->stockStatus();
    $styles = [
        'in_stock' => ['text-emerald-700', 'bg-emerald-500'],
        'low_stock' => ['text-amber-700', 'bg-amber-500'],
        'out_of_stock' => ['text-red-700', 'bg-red-500'],
        'backorder' => ['text-brand-700', 'bg-brand-600'],
    ];
    [$textColor, $dotColor] = $styles[$status->value];
@endphp

<p {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 text-sm font-medium whitespace-nowrap {$textColor}"]) }}>
    <span class="size-1.5 shrink-0 rounded-full {{ $dotColor }}" aria-hidden="true"></span>
    {{ $status->label() }}
    @if ($showQuantity && $status->value === 'low_stock')
        <span class="font-normal text-muted">— only {{ $product->availableQuantity() }} left</span>
    @endif
</p>
