@props(['product', 'size' => 'size-11'])

<span {{ $attributes->merge(['class' => "flex {$size} shrink-0 items-center justify-center overflow-hidden rounded-lg bg-surface ring-1 ring-line"]) }}>
    @if ($product->primaryImage)
        <img src="{{ $product->primaryImage->src('thumb') }}" alt="" class="size-full object-contain p-0.5" loading="lazy">
    @else
        <x-icon name="cube" class="size-5 text-slate-300" />
    @endif
</span>
