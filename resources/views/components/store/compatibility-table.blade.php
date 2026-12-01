@props(['compatibilities'])

@php
    // Only show the columns that at least one row actually uses.
    $optionalColumns = collect([
        'manufacturer' => 'Manufacturer',
        'equipment_type' => 'Equipment',
        'panel_model' => 'Panel model',
        'chassis_number' => 'Chassis',
        'board_number' => 'Board number',
    ])->filter(fn (string $label, string $column): bool => $compatibilities->contains(fn ($row) => filled($row->{$column})));
    $hasNotes = $compatibilities->contains(fn ($row) => filled($row->notes));
    $landingPages = app(App\Services\Seo\CompatibilityPages::class)->indexableSlugs();
@endphp

@if ($compatibilities->isEmpty())
    <p class="rounded-md border border-line bg-surface p-4 text-sm text-muted">This is a general-purpose component. Match it to your circuit using the specifications above.</p>
@else
    <div {{ $attributes->merge(['class' => 'relative overflow-x-auto rounded-md border border-line bg-white']) }}>
        <table class="min-w-full divide-y divide-line text-left text-sm">
            <thead class="bg-surface text-ink-900">
                <tr>
                    <th scope="col" class="px-4 py-2.5 font-semibold">Model number</th>
                    @foreach ($optionalColumns as $label)
                        <th scope="col" class="px-4 py-2.5 font-semibold">{{ $label }}</th>
                    @endforeach
                    @if ($hasNotes)
                        <th scope="col" class="px-4 py-2.5 font-semibold">Notes</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-line bg-white">
                @foreach ($compatibilities as $compatibility)
                    <tr class="hover:bg-surface">
                        <td class="px-4 py-2.5 font-mono font-medium whitespace-nowrap text-ink-900">
                            @if ($compatibility->model_slug && in_array($compatibility->model_slug, $landingPages, true))
                                <a href="{{ route('compatibility.show', $compatibility->model_slug) }}" class="text-brand-700 underline decoration-brand-600/40 underline-offset-2 hover:decoration-brand-700" title="All parts for {{ $compatibility->modelLabel() }}">{{ $compatibility->model_number }}</a>
                            @else
                                {{ $compatibility->model_number }}
                            @endif
                        </td>
                        @foreach ($optionalColumns as $column => $label)
                            <td class="px-4 py-2.5 whitespace-nowrap text-ink-800">{{ $compatibility->{$column} ?? '—' }}</td>
                        @endforeach
                        @if ($hasNotes)
                            <td class="px-4 py-2.5 text-muted">{{ $compatibility->notes ?? '—' }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
