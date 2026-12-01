@php
    $isEdit = $address->exists;
    $postalRequired = config('countries.postal_code_required');
    $regionLabels = config('countries.region_labels');
@endphp

<x-layouts.account :title="$isEdit ? 'Edit address' : 'Add an address'"
    :breadcrumbs="[['label' => 'Addresses', 'url' => route('account.addresses.index')], ['label' => $isEdit ? 'Edit' : 'New']]">
    <x-admin.form-section :title="$isEdit ? $address->label : 'Address details'" icon="map-pin">
        <form method="POST" action="{{ $isEdit ? route('account.addresses.update', $address) : route('account.addresses.store') }}"
            x-data="{ country: @js(old('country_code', $address->country_code)), postalRequired: @js($postalRequired), regionLabels: @js($regionLabels) }"
            class="grid gap-5 sm:grid-cols-2">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            <x-ui.input name="label" label="Address name" :value="$address->label" placeholder="Home, Office, Workshop…" required maxlength="50" />
            <x-ui.select name="type" label="Address type" :options="App\Enums\AddressType::options()" :selected="$address->type?->value ?? $address->type" />
            <x-ui.input name="recipient_name" label="Recipient name" :value="$address->recipient_name" autocomplete="name" required />
            <x-ui.input name="phone" type="tel" label="Phone number" :value="$address->phone" autocomplete="tel" required />

            <div class="flex flex-col gap-1.5 sm:col-span-2">
                <label for="country_code" class="text-sm font-medium text-ink-800">Country</label>
                <select id="country_code" name="country_code" x-model="country" autocomplete="country"
                    class="h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none">
                    @foreach (config('countries.list') as $code => $name)
                        <option value="{{ $code }}" @selected(old('country_code', $address->country_code) === $code)>{{ $name }}</option>
                    @endforeach
                </select>
                @error('country_code')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-2">
                <x-ui.input name="street_address" label="Street address" :value="$address->street_address" autocomplete="address-line1" required />
            </div>
            <div class="sm:col-span-2">
                <x-ui.input name="address_line_2" label="Apartment, suite, landmark (optional)" :value="$address->address_line_2" autocomplete="address-line2" />
            </div>
            <x-ui.input name="city" label="City / town" :value="$address->city" autocomplete="address-level2" required />
            <div class="flex flex-col gap-1.5">
                <label for="state" class="text-sm font-medium text-ink-800" x-text="regionLabels[country] ?? 'State / region'">State / region</label>
                <input id="state" name="state" type="text" value="{{ old('state', $address->state) }}" autocomplete="address-level1" required maxlength="100"
                    @class(['h-11 rounded-xl border px-3 text-sm focus:ring-4 focus:outline-none', 'border-red-400' => $errors->has('state'), 'border-ink-700/25 focus:border-brand-600 focus:ring-brand-500/10' => ! $errors->has('state')])>
                @error('state')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="postal_code" class="text-sm font-medium text-ink-800">Postal code <span x-show="! postalRequired.includes(country)" class="font-normal text-muted">(optional)</span></label>
                <input id="postal_code" name="postal_code" type="text" value="{{ old('postal_code', $address->postal_code) }}" autocomplete="postal-code" maxlength="20" :required="postalRequired.includes(country)"
                    @class(['h-11 rounded-xl border px-3 text-sm uppercase focus:ring-4 focus:outline-none', 'border-red-400' => $errors->has('postal_code'), 'border-ink-700/25 focus:border-brand-600 focus:ring-brand-500/10' => ! $errors->has('postal_code')])>
                @error('postal_code')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            </div>

            <fieldset class="space-y-2 sm:col-span-2">
                <legend class="text-sm font-medium text-ink-800">Defaults</legend>
                @if ($isFirst)
                    <p class="text-sm text-muted">Your first address becomes your default for shipping and billing.</p>
                @else
                    <input type="hidden" name="is_default_shipping" value="0">
                    <x-ui.checkbox name="is_default_shipping" label="Use as my default shipping address" :checked="old('is_default_shipping', $address->is_default_shipping)" />
                    <input type="hidden" name="is_default_billing" value="0">
                    <x-ui.checkbox name="is_default_billing" label="Use as my default billing address" :checked="old('is_default_billing', $address->is_default_billing)" />
                @endif
            </fieldset>

            <div class="flex gap-3 sm:col-span-2">
                <x-ui.button type="submit">{{ $isEdit ? 'Save address' : 'Add address' }}</x-ui.button>
                <x-ui.button :href="route('account.addresses.index')" variant="secondary">Cancel</x-ui.button>
            </div>
        </form>
    </x-admin.form-section>
</x-layouts.account>
