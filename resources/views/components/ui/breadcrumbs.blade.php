{{--
    Items: [['label' => 'Shop', 'url' => route('shop')], ['label' => 'Current page']]
    "Home" is prepended automatically. Also emits BreadcrumbList structured data.
--}}
@props(['items' => [], 'inverted' => false])

@php
    $trail = [['label' => 'Home', 'url' => route('home')], ...$items];

    $structuredData = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => collect($trail)->values()->map(fn (array $item, int $index): array => array_filter([
            '@type' => 'ListItem',
            'position' => $index + 1,
            'name' => $item['label'],
            'item' => $item['url'] ?? url()->current(),
        ]))->all(),
    ];
@endphp

<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'text-sm']) }}>
    <ol @class(['flex flex-wrap items-center gap-1.5', 'text-muted' => ! $inverted, 'text-slate-300' => $inverted])>
        @foreach ($trail as $item)
            <li class="flex items-center gap-1.5">
                @if (! $loop->first)
                    <x-icon name="chevron-right" @class(['size-3.5', 'text-muted' => ! $inverted, 'text-muted' => $inverted]) />
                @endif
                @if (! $loop->last && isset($item['url']))
                    <a href="{{ $item['url'] }}" @class(['transition', 'hover:text-brand-700' => ! $inverted, 'hover:text-white' => $inverted])>{{ $item['label'] }}</a>
                @else
                    <span aria-current="page" @class(['font-medium', 'text-ink-900' => ! $inverted, 'text-white' => $inverted])>{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>

@push('structured-data')
    <script type="application/ld+json">@json($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)</script>
@endpush
