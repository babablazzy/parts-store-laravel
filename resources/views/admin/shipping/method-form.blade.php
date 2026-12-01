@php($isEdit = $method->exists)

<x-layouts.admin :title="$isEdit ? 'Edit delivery method' : 'New delivery method'" :subtitle="$zone->name"
    :breadcrumbs="[['label' => 'Shipping', 'url' => route('admin.shipping.index')], ['label' => $isEdit ? 'Edit method' : 'New method']]">
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_22rem]">
        <form method="POST" action="{{ $isEdit ? route('admin.shipping.methods.update', [$zone, $method]) : route('admin.shipping.methods.store', $zone) }}" class="space-y-6">
            @csrf
            @if ($isEdit) @method('PUT') @endif
            <x-admin.form-section title="Method" icon="truck" description="Price = base rate + rate per kg × parcel weight, or free when the order (after discounts) reaches the threshold.">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.input name="name" label="Name *" :value="$method->name" required maxlength="100" />
                    <x-ui.input name="code" label="Code" :value="$method->code" hint="Leave blank to generate from the name." maxlength="50" />
                    <x-ui.select name="type" label="Type" :options="App\Enums\ShippingMethodType::options()" :selected="$method->type?->value" />
                    <x-ui.input name="delivery_estimate" label="Delivery estimate" :value="$method->delivery_estimate" placeholder="2–4 business days" maxlength="100" />
                    <x-ui.input name="base_rate" type="number" step="0.01" min="0" label="Base rate (₦) *" :value="$method->base_rate" required />
                    <x-ui.input name="per_kg_rate" type="number" step="0.01" min="0" label="Rate per kg (₦) *" :value="$method->per_kg_rate" required />
                    <x-ui.input name="free_shipping_threshold" type="number" step="0.01" min="0" label="Free above (₦)" :value="$method->free_shipping_threshold" hint="Leave blank for never free." />
                    <x-ui.input name="sort_order" type="number" min="0" label="Sort order" :value="$method->sort_order ?? 0" />
                    <div class="sm:col-span-2"><x-ui.input name="description" label="Description shown at checkout" :value="$method->description" maxlength="255" /></div>
                    <div>
                        <input type="hidden" name="is_active" value="0">
                        <x-ui.checkbox name="is_active" label="Active" :checked="old('is_active', $method->is_active)" />
                    </div>
                </div>
            </x-admin.form-section>
            <x-ui.button type="submit" size="lg">{{ $isEdit ? 'Save method' : 'Add method' }}</x-ui.button>
        </form>

        @if ($isEdit)
            <aside>
                <section class="rounded-2xl border border-red-200 bg-red-50/50 p-5">
                    <h2 class="font-bold text-red-800">Delete method</h2>
                    <form method="POST" action="{{ route('admin.shipping.methods.destroy', [$zone, $method]) }}" class="mt-3 space-y-3" x-data="{ sure: false }">
                        @csrf @method('DELETE')
                        <label class="flex items-center gap-2 text-sm text-red-900"><input type="checkbox" x-model="sure" class="accent-red-600"> Yes, delete this method</label>
                        <x-ui.button type="submit" variant="danger" class="w-full" x-bind:disabled="! sure">Delete method</x-ui.button>
                    </form>
                </section>
            </aside>
        @endif
    </div>
</x-layouts.admin>
