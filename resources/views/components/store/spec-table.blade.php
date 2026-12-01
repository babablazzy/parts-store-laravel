{{--
    Renders any product's technical specifications, whatever its type.
    $groups: Collection<string groupName, Collection<ProductSpecification>>
--}}
@props(['groups'])

@if ($groups->isEmpty())
    <x-ui.alert type="info">Technical specifications for this part have not been published yet. Contact us with the part number for details.</x-ui.alert>
@else
    <div {{ $attributes->merge(['class' => 'grid gap-6 lg:grid-cols-2']) }}>
        @foreach ($groups as $groupName => $specifications)
            <section aria-labelledby="spec-group-{{ $loop->index }}" class="overflow-hidden rounded-md border border-line bg-white">
                <h3 id="spec-group-{{ $loop->index }}" class="border-b border-line bg-surface px-4 py-2.5 text-sm font-semibold text-ink-900">{{ $groupName }}</h3>
                <dl class="divide-y divide-line">
                    @foreach ($specifications as $specification)
                        <div class="grid grid-cols-5 gap-4 px-4 py-2.5 text-sm">
                            <dt class="col-span-2 text-muted">{{ $specification->label }}</dt>
                            <dd class="col-span-3 font-medium break-words text-ink-900">{{ $specification->displayValue() }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endforeach
    </div>
@endif
