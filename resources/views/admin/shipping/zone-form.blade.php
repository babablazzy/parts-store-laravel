@php($isEdit = $zone->exists)

<x-layouts.admin :title="$isEdit ? 'Edit zone' : 'New delivery zone'" :subtitle="$isEdit ? $zone->name : null"
    :breadcrumbs="[['label' => 'Shipping', 'url' => route('admin.shipping.index')], ['label' => $isEdit ? 'Edit zone' : 'New zone']]">
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_22rem]">
        <form method="POST" action="{{ $isEdit ? route('admin.shipping.zones.update', $zone) : route('admin.shipping.zones.store') }}" class="space-y-6">
            @csrf
            @if ($isEdit) @method('PUT') @endif
            <x-admin.form-section title="Zone" icon="truck">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.input name="name" label="Name *" :value="$zone->name" required maxlength="100" />
                    <x-ui.input name="sort_order" type="number" min="0" label="Sort order" :value="$zone->sort_order ?? 0" />
                    <div class="sm:col-span-2">
                        <x-ui.textarea name="destinations" label="Destinations *" :value="$destinations" rows="5" required />
                        <p class="mt-1.5 text-sm text-muted">One per line: <code>NG</code> for a whole country, <code>NG:Lagos</code> for one state or region, or <code>*</code> for every other country.</p>
                    </div>
                    <div>
                        <input type="hidden" name="is_active" value="0">
                        <x-ui.checkbox name="is_active" label="Active" :checked="old('is_active', $zone->is_active)" />
                    </div>
                </div>
            </x-admin.form-section>
            <x-ui.button type="submit" size="lg">{{ $isEdit ? 'Save zone' : 'Create zone' }}</x-ui.button>
        </form>

        @if ($isEdit)
            <aside>
                <section class="rounded-2xl border border-red-200 bg-red-50/50 p-5">
                    <h2 class="font-bold text-red-800">Delete zone</h2>
                    <p class="mt-1 text-sm text-red-900/80">Its delivery methods are deleted too. Past orders keep their delivery details.</p>
                    <form method="POST" action="{{ route('admin.shipping.zones.destroy', $zone) }}" class="mt-4 space-y-3" x-data="{ sure: false }">
                        @csrf @method('DELETE')
                        <label class="flex items-center gap-2 text-sm text-red-900"><input type="checkbox" x-model="sure" class="accent-red-600"> Yes, delete this zone</label>
                        <x-ui.button type="submit" variant="danger" class="w-full" x-bind:disabled="! sure">Delete zone</x-ui.button>
                    </form>
                </section>
            </aside>
        @endif
    </div>
</x-layouts.admin>
