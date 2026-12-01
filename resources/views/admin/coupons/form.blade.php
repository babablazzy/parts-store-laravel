@php
    $isEdit = $coupon->exists;
    $selectedProducts = array_map('intval', (array) old('product_ids', $coupon->products?->pluck('id')->all() ?? []));
    $selectedCategories = array_map('intval', (array) old('category_ids', $coupon->categories?->pluck('id')->all() ?? []));
@endphp

<x-layouts.admin :title="$isEdit ? 'Edit coupon' : 'New coupon'" :subtitle="$isEdit ? $coupon->code : null"
    :breadcrumbs="[['label' => 'Coupons', 'url' => route('admin.coupons.index')], ['label' => $isEdit ? 'Edit' : 'New']]">
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_22rem]">
        <form method="POST" action="{{ $isEdit ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="space-y-6"
            x-data="{ scope: @js(old('applies_to', $coupon->applies_to?->value)), type: @js(old('type', $coupon->type?->value)) }">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            <x-admin.form-section title="Discount" icon="bolt">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.input name="code" label="Code *" :value="$coupon->code" required maxlength="50" class="font-mono uppercase" />
                    <x-ui.input name="description" label="Internal description" :value="$coupon->description" maxlength="255" />
                    <x-ui.select name="type" label="Type" :options="App\Enums\CouponType::options()" :selected="$coupon->type?->value" x-model="type" />
                    <div>
                        <x-ui.input name="value" type="number" step="0.01" min="0.01" label="Value *" :value="$coupon->value" required />
                        <p class="mt-1 text-xs text-muted" x-text="type === 'percentage' ? 'Percent off eligible items (max 100).' : 'Naira off eligible items.'"></p>
                    </div>
                    <x-ui.input name="minimum_order_amount" type="number" step="0.01" min="0" label="Minimum order (₦)" :value="$coupon->minimum_order_amount" />
                    <x-ui.input name="maximum_discount" type="number" step="0.01" min="0" label="Maximum discount (₦)" :value="$coupon->maximum_discount" />
                </div>
            </x-admin.form-section>

            <x-admin.form-section title="Limits and dates" icon="clock">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.input name="starts_at" type="datetime-local" label="Starts" :value="$coupon->starts_at?->format('Y-m-d\TH:i')" />
                    <x-ui.input name="expires_at" type="datetime-local" label="Expires" :value="$coupon->expires_at?->format('Y-m-d\TH:i')" />
                    <x-ui.input name="usage_limit" type="number" min="1" label="Total uses" :value="$coupon->usage_limit" hint="Blank = unlimited." />
                    <x-ui.input name="per_customer_limit" type="number" min="1" label="Uses per customer" :value="$coupon->per_customer_limit" hint="Matched by account and email." />
                    <div>
                        <input type="hidden" name="is_active" value="0">
                        <x-ui.checkbox name="is_active" label="Active" :checked="old('is_active', $coupon->is_active)" />
                    </div>
                </div>
            </x-admin.form-section>

            <x-admin.form-section title="Applies to" icon="filter">
                <x-ui.select name="applies_to" label="Eligible items" :options="App\Enums\CouponScope::options()" :selected="$coupon->applies_to?->value" x-model="scope" />
                <div x-show="scope === 'products'" x-cloak class="mt-4">
                    <label for="product_ids" class="text-sm font-medium text-ink-800">Products</label>
                    <select id="product_ids" name="product_ids[]" multiple size="8" class="mt-1.5 w-full rounded-xl border border-slate-300 p-2 text-sm">
                        @foreach ($products as $id => $label)
                            <option value="{{ $id }}" @selected(in_array($id, $selectedProducts, true))>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('product_ids')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div x-show="scope === 'categories'" x-cloak class="mt-4">
                    <label for="category_ids" class="text-sm font-medium text-ink-800">Categories</label>
                    <select id="category_ids" name="category_ids[]" multiple size="8" class="mt-1.5 w-full rounded-xl border border-slate-300 p-2 text-sm">
                        @foreach ($categories as $id => $name)
                            <option value="{{ $id }}" @selected(in_array($id, $selectedCategories, true))>{{ $name }}</option>
                        @endforeach
                    </select>
                    @error('category_ids')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <p class="mt-2 text-xs text-muted">Hold Ctrl (or ⌘) to choose more than one.</p>
            </x-admin.form-section>

            <x-ui.button type="submit" size="lg">{{ $isEdit ? 'Save coupon' : 'Create coupon' }}</x-ui.button>
        </form>

        @if ($isEdit)
            <aside>
                <section class="rounded-2xl border border-red-200 bg-red-50/50 p-5">
                    <h2 class="font-bold text-red-800">{{ $coupon->redemptions_count ? 'Switch off coupon' : 'Delete coupon' }}</h2>
                    <p class="mt-1 text-sm text-red-900/80">{{ $coupon->redemptions_count ? "Used on {$coupon->redemptions_count} ".str('order')->plural($coupon->redemptions_count).', so it is kept for order history and switched off.' : 'Not used yet, so it can be deleted.' }}</p>
                    <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" class="mt-3 space-y-3" x-data="{ sure: false }">
                        @csrf @method('DELETE')
                        <label class="flex items-center gap-2 text-sm text-red-900"><input type="checkbox" x-model="sure" class="accent-red-600"> I am sure</label>
                        <x-ui.button type="submit" variant="danger" class="w-full" x-bind:disabled="! sure">{{ $coupon->redemptions_count ? 'Switch off' : 'Delete' }}</x-ui.button>
                    </form>
                </section>
            </aside>
        @endif
    </div>
</x-layouts.admin>
