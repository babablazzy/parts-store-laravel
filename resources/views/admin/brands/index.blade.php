<x-layouts.admin title="Brands" subtitle="Manufacturers and brands used to identify parts.">
    <x-slot:actions>
        <x-ui.button :href="route('admin.brands.create')" icon="plus">New brand</x-ui.button>
    </x-slot:actions>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.brands.index') }}" @class(['rounded-full px-4 py-1.5 text-sm font-semibold', 'bg-ink-900 text-white' => ! $showArchived, 'bg-white text-muted ring-1 ring-line' => $showArchived])>Current</a>
        <a href="{{ route('admin.brands.index', ['archived' => 1]) }}" @class(['rounded-full px-4 py-1.5 text-sm font-semibold', 'bg-ink-900 text-white' => $showArchived, 'bg-white text-muted ring-1 ring-line' => ! $showArchived])>Archived ({{ $archivedCount }})</a>
        <form method="GET" class="ml-auto flex gap-2">
            @if ($showArchived)<input type="hidden" name="archived" value="1">@endif
            <label for="brand-search" class="sr-only">Search brands</label>
            <input id="brand-search" type="search" name="q" value="{{ $search }}" placeholder="Search brands" class="h-9 rounded-xl border border-line bg-white px-3 text-sm focus:border-brand-400 focus:outline-none">
        </form>
    </div>

    @if ($brands->isEmpty())
        <x-ui.empty-state icon="star" title="No brands found" />
    @else
        <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($brands as $brand)
                <li class="flex items-center gap-4 rounded-2xl border border-line bg-white p-4 shadow-card">
                    <span class="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-surface ring-1 ring-line">
                        @if ($brand->logoUrl())
                            <img src="{{ $brand->logoUrl() }}" alt="" class="size-full object-contain p-1">
                        @else
                            <span class="text-lg font-black text-brand-700">{{ $brand->initials() }}</span>
                        @endif
                    </span>
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('admin.brands.edit', $brand) }}" class="font-semibold text-ink-900 hover:text-brand-700">{{ $brand->name }}</a>
                        <p class="text-xs text-muted">{{ $brand->products_count }} {{ str('product')->plural($brand->products_count) }}</p>
                        <div class="mt-1 flex gap-1">
                            <x-ui.badge :color="$brand->status->badgeColor()">{{ $brand->status->label() }}</x-ui.badge>
                            @if ($brand->is_featured)<x-ui.badge color="violet">Featured</x-ui.badge>@endif
                        </div>
                    </div>
                    <form method="POST" action="{{ $brand->status->value === 'archived' ? route('admin.brands.restore', $brand) : route('admin.brands.archive', $brand) }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="text-xs font-semibold text-muted hover:text-ink-900">{{ $brand->status->value === 'archived' ? 'Restore' : 'Archive' }}</button>
                    </form>
                </li>
            @endforeach
        </ul>
        <x-ui.pagination :paginator="$brands" />
    @endif
</x-layouts.admin>
