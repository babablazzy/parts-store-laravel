@php
    $page = $products->currentPage();
    $title = "Spare parts for {$model}".($equipment ? " {$equipment}" : '');
    $identifiers = collect(['Panel' => $panels, 'Board' => $boards, 'Chassis' => $chassis])->filter(fn ($values) => $values->isNotEmpty());
    $description = "Replacement parts that fit the {$model}: {$products->total()} ".str('part')->plural($products->total()).' matched by model number'
        .($panels->isNotEmpty() ? ', including panel '.$panels->take(2)->implode(', ') : '').'.';
    $breadcrumbs = [['label' => 'Shop', 'url' => route('shop')]];
    if ($manufacturer) {
        $breadcrumbs[] = ['label' => $manufacturer, 'url' => route('shop', ['q' => $manufacturer])];
    }
    $breadcrumbs[] = ['label' => $model];
@endphp

<x-layouts.store :title="$title.($page > 1 ? ' — Page '.$page : '')" :description="$description"
    :canonical="$page > 1 ? route('compatibility.show', [$slug, 'page' => $page]) : route('compatibility.show', $slug)"
    :robots="$indexable ? null : 'noindex, follow'">

    <x-store.page-hero :title="$title" eyebrow="Compatible parts" :breadcrumbs="$breadcrumbs"
        description="Parts confirmed to fit this model. Always compare the part or panel number on your old part before ordering." />

    <div class="bg-surface">
        <div class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            @if ($identifiers->isNotEmpty())
                <section class="rounded-2xl border border-line bg-white p-5 shadow-card" aria-label="Model identifiers">
                    <h2 class="font-semibold text-ink-900">Known identifiers for {{ $model }}</h2>
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
                        @foreach ($identifiers as $label => $values)
                            <div>
                                <dt class="text-xs font-semibold tracking-wide text-muted uppercase">{{ $label }} {{ str('number')->plural($values->count()) }}</dt>
                                <dd class="mt-1 font-mono break-words text-ink-900">{{ $values->implode(', ') }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif

            <x-store.product-grid :products="$products" />
            <x-ui.pagination :paginator="$products" />
        </div>
    </div>
</x-layouts.store>
