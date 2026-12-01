<x-layouts.admin title="Product types" subtitle="Each type defines the specification fields shown on its products.">
    <x-slot:actions>
        <x-ui.button :href="route('admin.product-types.create')" icon="plus">New product type</x-ui.button>
    </x-slot:actions>

    @error('product_type')<x-ui.alert type="error" class="mb-4">{{ $message }}</x-ui.alert>@enderror

    @if ($types->isEmpty())
        <x-ui.empty-state icon="cpu" title="No product types yet" description="Create a type such as “TV Power Board” and define its specification fields.">
            <x-ui.button :href="route('admin.product-types.create')" icon="plus">New product type</x-ui.button>
        </x-ui.empty-state>
    @else
        <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($types as $type)
                <li class="group relative flex flex-col rounded-2xl border border-line bg-white p-5 shadow-card transition hover:shadow-lift">
                    <div class="flex items-start justify-between gap-3">
                        <span class="flex size-11 items-center justify-center rounded-md border border-line bg-surface text-ink-700"><x-icon name="cpu" class="size-5" /></span>
                        <x-ui.badge :color="$type->status->badgeColor()">{{ $type->status->label() }}</x-ui.badge>
                    </div>
                    <h2 class="mt-4 font-bold">
                        <a href="{{ route('admin.product-types.edit', $type) }}" class="after:absolute after:inset-0 hover:text-brand-700">{{ $type->name }}</a>
                    </h2>
                    <p class="mt-1 line-clamp-2 text-sm text-muted">{{ $type->description ?? 'No description.' }}</p>
                    <div class="mt-4 flex gap-4 border-t border-line pt-3 text-xs text-muted">
                        <span><span class="font-bold text-ink-900">{{ $type->active_specification_fields_count }}</span> fields</span>
                        <span><span class="font-bold text-ink-900">{{ $type->products_count }}</span> products</span>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.admin>
