@props(['products', 'columns' => 4, 'highlight' => null])

<ul role="list" {{ $attributes->class([
    'grid grid-cols-2 gap-3 sm:gap-4',
    'md:grid-cols-3' => $columns >= 3,
    'lg:grid-cols-4' => $columns >= 4,
]) }}>
    @foreach ($products as $product)
        <li class="flex min-w-0"><x-store.product-card :product="$product" :highlight="$highlight" class="w-full" /></li>
    @endforeach
</ul>
