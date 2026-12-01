@props(['product', 'highlight' => null])

@php($isPurchasable = $product->stockStatus()->isPurchasable())

<article {{ $attributes->merge(['class' => 'group relative flex flex-col rounded-(--radius-card) border border-line bg-white shadow-card transition-[border-color,box-shadow] duration-150 hover:border-ink-700/30 hover:shadow-lift']) }}>
    <div class="relative aspect-square overflow-hidden rounded-t-(--radius-card) border-b border-line bg-white">
        @if ($product->primaryImage)
            <img src="{{ $product->primaryImage->src('card') }}"
                @if ($srcset = $product->primaryImage->srcset()) srcset="{{ $srcset }}" sizes="(min-width: 1024px) 25vw, 50vw" @endif
                alt="{{ $product->primaryImage->alt_text ?? $product->name }}"
                loading="lazy" decoding="async" width="400" height="400"
                class="size-full object-contain p-4">
        @else
            <div class="flex size-full items-center justify-center bg-surface text-ink-700/30">
                <x-icon name="cube" class="size-10" />
            </div>
        @endif

        @if ($product->isOnSale() || $product->condition->value !== 'new')
            <div class="absolute top-2 left-2 flex flex-col items-start gap-1">
                @if ($product->isOnSale())
                    <x-ui.badge color="red">Sale</x-ui.badge>
                @endif
                @if ($product->condition->value !== 'new')
                    <x-ui.badge color="slate">{{ $product->condition->label() }}</x-ui.badge>
                @endif
            </div>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-3 sm:p-4">
        <p class="truncate text-xs text-muted">
            @if ($product->brand)
                <span class="font-medium text-ink-800">{{ $product->brand->name }}</span> ·
            @endif
            <span class="font-mono">{{ App\Support\Highlighter::highlight($product->mpn ?: $product->sku, $highlight) }}</span>
        </p>

        <h3 class="mt-1 line-clamp-2 min-h-10 text-sm leading-5 font-medium text-ink-900 group-hover:text-brand-700">
            <a href="{{ route('products.show', $product) }}" class="after:absolute after:inset-0 after:rounded-(--radius-card) focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-brand-600">
                {{ App\Support\Highlighter::highlight($product->name, $highlight) }}
            </a>
        </h3>

        <div class="mt-auto pt-3">
            <x-store.price :product="$product" size="sm" />
            <x-store.stock-status :product="$product" class="mt-0.5 text-xs" />
        </div>

        @if ($isPurchasable)
            <x-ui.button type="button" variant="secondary" size="sm" icon="cart" class="relative z-10 mt-3 w-full"
                x-data x-on:click="$store.cart.add({{ $product->id }}, 1)" ::disabled="$store.cart.loading">
                Add to cart
            </x-ui.button>
        @else
            <x-ui.button :href="route('products.show', $product)" variant="ghost" size="sm" class="relative z-10 mt-3 w-full border border-line">
                View details
            </x-ui.button>
        @endif
    </div>
</article>
