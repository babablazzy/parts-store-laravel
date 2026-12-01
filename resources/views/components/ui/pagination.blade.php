@props(['paginator'])

@if ($paginator->hasPages())
    <div {{ $attributes->merge(['class' => 'mt-10']) }}>
        {{ $paginator->onEachSide(1)->links() }}
    </div>
@endif
