<x-layouts.admin title="Categories" subtitle="Organise products into nested categories.">
    <x-slot:actions>
        <x-ui.button :href="route('admin.categories.create')" icon="plus">New category</x-ui.button>
    </x-slot:actions>

    <div class="mb-4 flex gap-2">
        <a href="{{ route('admin.categories.index') }}" @class(['rounded-full px-4 py-1.5 text-sm font-semibold', 'bg-ink-900 text-white' => ! $showArchived, 'bg-white text-muted ring-1 ring-line' => $showArchived])>Current</a>
        <a href="{{ route('admin.categories.index', ['archived' => 1]) }}" @class(['rounded-full px-4 py-1.5 text-sm font-semibold', 'bg-ink-900 text-white' => $showArchived, 'bg-white text-muted ring-1 ring-line' => ! $showArchived])>Archived ({{ $archivedCount }})</a>
    </div>

    @if ($rows->isEmpty())
        <x-ui.empty-state icon="filter" :title="$showArchived ? 'No archived categories' : 'No categories yet'" />
    @else
        <div class="overflow-hidden rounded-2xl border border-line bg-white shadow-card">
            <div class="relative overflow-x-auto">
                <table class="min-w-full divide-y divide-line text-sm">
                    <thead class="bg-surface text-left text-xs font-semibold tracking-wide text-muted uppercase">
                        <tr>
                            <th scope="col" class="px-5 py-3">Category</th>
                            <th scope="col" class="px-3 py-3">Slug</th>
                            <th scope="col" class="px-3 py-3 text-right">Products</th>
                            <th scope="col" class="px-3 py-3">Status</th>
                            <th scope="col" class="px-5 py-3 text-right"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($rows as $row)
                            @php($category = $row['category'])
                            <tr class="hover:bg-brand-50/40">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3" style="padding-left: {{ $row['depth'] * 1.75 }}rem">
                                        @if ($row['depth'] > 0)<span class="text-slate-300" aria-hidden="true">└</span>@endif
                                        @if ($category->imageUrl())
                                            <img src="{{ $category->imageUrl() }}" alt="" class="size-9 rounded-lg object-cover ring-1 ring-line">
                                        @else
                                            <x-store.category-icon :category="$category" size="sm" />
                                        @endif
                                        <div>
                                            <a href="{{ route('admin.categories.edit', $category) }}" class="font-semibold text-ink-900 hover:text-brand-700">{{ $category->name }}</a>
                                            @if ($category->children_count)<p class="text-xs text-muted">{{ $category->children_count }} sub-categories</p>@endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3 font-mono text-xs text-muted">{{ $category->slug }}</td>
                                <td class="px-3 py-3 text-right tabular-nums">{{ $category->products_count }}</td>
                                <td class="px-3 py-3"><x-ui.badge :color="$category->status->badgeColor()">{{ $category->status->label() }}</x-ui.badge></td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="text-sm font-semibold text-brand-700 hover:text-brand-800">Edit</a>
                                    <form method="POST" action="{{ $category->status->value === 'archived' ? route('admin.categories.restore', $category) : route('admin.categories.archive', $category) }}" class="ml-3 inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="text-sm font-semibold text-muted hover:text-ink-900">{{ $category->status->value === 'archived' ? 'Restore' : 'Archive' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-layouts.admin>
