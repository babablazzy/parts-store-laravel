@php
    $isEdit = $product->exists;
    $existingImages = $product->exists ? $product->images->map(fn ($image) => [
        'id' => $image->id,
        'src' => $image->src('thumb'),
        'alt' => old("images.{$image->id}.alt_text", $image->alt_text),
        'remove' => (bool) old("images.{$image->id}.remove", false),
    ])->values() : collect();
    $compatibilityRows = old('compatibilities', $product->exists ? $product->compatibilities->map->only([
        'manufacturer', 'equipment_type', 'model_number', 'panel_model', 'chassis_number', 'board_number', 'notes',
    ])->values()->all() : []);
    $specificationErrors = collect($errors->getMessages())->filter(fn ($messages, $key) => str_starts_with($key, 'specifications.'));
    $sections = [
        'general' => 'General', 'pricing' => 'Pricing', 'inventory' => 'Inventory', 'specifications' => 'Specifications',
        'compatibility' => 'Compatibility', 'images' => 'Images', 'shipping' => 'Shipping', 'warranty' => 'Warranty', 'seo' => 'SEO',
    ];
@endphp

<x-layouts.admin
    :title="$isEdit ? 'Edit product' : 'New product'"
    :subtitle="$isEdit ? $product->name.' · '.$product->sku : 'Fill in the sections below. Only the fields for the selected product type are shown.'"
    :breadcrumbs="[['label' => 'Products', 'url' => route('admin.products.index')], ['label' => $isEdit ? 'Edit' : 'New']]">

    <x-slot:actions>
        @if ($isEdit)
            <x-ui.button :href="route('admin.products.show', $product)" variant="secondary" icon="arrow-path">Stock &amp; history</x-ui.button>
            @if ($product->isPublished())
                <x-ui.button :href="route('products.show', $product)" variant="secondary" target="_blank" rel="noopener">View in store ↗</x-ui.button>
            @endif
        @endif
    </x-slot:actions>

    <form method="POST" enctype="multipart/form-data"
        action="{{ $isEdit ? route('admin.products.update', $product) : route('admin.products.store') }}"
        x-data="productForm({
            typeId: @js(old('product_type_id', $product->product_type_id)),
            definitions: @js($typeDefinitions),
            values: @js(old('specifications', $specificationValues)),
            errors: @js($specificationErrors),
            compatibilities: @js($compatibilityRows),
            images: @js($existingImages),
            primary: @js(old('primary_image')),
            name: @js(old('name', $product->name)),
            slug: @js(old('slug', $product->slug)),
        })"
        class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_20rem]">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <div class="min-w-0 space-y-6">
            <nav aria-label="Form sections" class="scrollbar-none -mx-1 flex gap-2 overflow-x-auto px-1">
                @foreach ($sections as $anchor => $label)
                    <a href="#{{ $anchor }}" class="shrink-0 rounded-full bg-white px-3.5 py-1.5 text-xs font-semibold text-muted ring-1 ring-line hover:bg-brand-600 hover:text-white hover:ring-brand-600">{{ $label }}</a>
                @endforeach
            </nav>

            {{-- General information --}}
            <x-admin.form-section id="general" title="General information" icon="info">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="flex flex-col gap-1.5 sm:col-span-2">
                        <label for="name" class="text-sm font-medium text-ink-800">Product name <span class="text-red-500">*</span></label>
                        <input id="name" name="name" type="text" required maxlength="255" x-model="name" x-on:input="suggestSlug()"
                            @class(['h-11 rounded-xl border px-3 text-sm focus:ring-4 focus:outline-none', 'border-red-400 focus:ring-red-500/10' => $errors->has('name'), 'border-slate-300 focus:border-brand-500 focus:ring-brand-500/10' => ! $errors->has('name')])>
                        @error('name')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="slug" class="text-sm font-medium text-ink-800">URL slug</label>
                        <div class="flex items-center overflow-hidden rounded-xl border border-slate-300 focus-within:border-brand-500 focus-within:ring-4 focus-within:ring-brand-500/10">
                            <span class="bg-surface px-3 py-2.5 text-xs text-muted">/product/</span>
                            <input id="slug" name="slug" type="text" maxlength="255" x-model="slug" x-on:input="slugTouched = true" class="h-11 min-w-0 flex-1 border-0 px-2 text-sm focus:outline-none">
                        </div>
                        @error('slug')<p class="text-sm text-red-600">{{ $message }}</p>@else<p class="text-xs text-muted">Leave blank to generate from the name. Changing it keeps the old URL working.</p>@enderror
                    </div>
                    <x-ui.input name="sku" label="SKU *" :value="$product->sku" required maxlength="64" class="font-mono" />
                    <x-ui.input name="mpn" label="Manufacturer part number (MPN)" :value="$product->mpn" maxlength="100" class="font-mono" />
                    <div class="flex flex-col gap-1.5">
                        <label for="product_type_id" class="text-sm font-medium text-ink-800">Product type <span class="text-red-500">*</span></label>
                        <select id="product_type_id" name="product_type_id" x-model="typeId" required
                            class="h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none">
                            <option value="">Choose a type…</option>
                            @foreach ($typeOptions as $id => $label)
                                <option value="{{ $id }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('product_type_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <x-ui.select name="category_id" label="Category *" :options="$categoryOptions" :selected="$product->category_id" placeholder="Choose a category…" required />
                    <x-ui.select name="brand_id" label="Brand" :options="$brandOptions" :selected="$product->brand_id" placeholder="No brand" />
                    <div class="sm:col-span-2">
                        <x-ui.textarea name="short_description" label="Short description" :value="$product->short_description" rows="2" maxlength="500" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-ui.textarea name="description" label="Full description" :value="$product->description" rows="7" />
                        <p class="mt-1 text-xs text-muted">Separate paragraphs with a blank line.</p>
                    </div>
                </div>
            </x-admin.form-section>

            {{-- Pricing --}}
            <x-admin.form-section id="pricing" title="Pricing" icon="bolt" description="Cost price is private and used for inventory valuation.">
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <x-ui.input name="price" type="number" step="0.01" min="0" label="Selling price *" :value="$product->price" required />
                    <x-ui.input name="sale_price" type="number" step="0.01" min="0" label="Sale price" :value="$product->sale_price" hint="Optional, lower than the selling price." />
                    <x-ui.input name="cost_price" type="number" step="0.01" min="0" label="Cost price" :value="$product->cost_price" />
                    <x-ui.select name="currency" label="Currency" :options="array_combine(array_keys(config('store.currency_symbols')), array_keys(config('store.currency_symbols')))" :selected="$product->currency ?? config('store.currency')" />
                </div>
            </x-admin.form-section>

            {{-- Inventory --}}
            <x-admin.form-section id="inventory" title="Inventory" icon="cube">
                <div class="grid gap-5 sm:grid-cols-3">
                    @if ($isEdit)
                        <div class="rounded-xl bg-surface p-4 ring-1 ring-line">
                            <p class="text-xs font-semibold text-muted uppercase">Current stock</p>
                            <p class="mt-1 text-2xl font-bold text-ink-900">{{ $product->stock_quantity }}</p>
                            <x-ui.badge :color="$product->stockStatus()->badgeColor()" class="mt-1">{{ $product->stockStatus()->label() }}</x-ui.badge>
                            <a href="{{ route('admin.products.show', $product) }}#adjust-stock" class="mt-2 block text-xs font-semibold text-brand-700 hover:text-brand-800">Adjust stock →</a>
                        </div>
                    @else
                        <x-ui.input name="stock_quantity" type="number" min="0" label="Opening stock" :value="0" hint="Recorded as opening stock in the stock history." />
                    @endif
                    <x-ui.input name="low_stock_threshold" type="number" min="0" label="Low stock threshold" :value="$product->low_stock_threshold" :hint="'Store default: '.config('store.low_stock_threshold')" />
                    <div class="flex flex-col justify-center gap-2">
                        <input type="hidden" name="allow_backorders" value="0">
                        <x-ui.checkbox name="allow_backorders" label="Allow backorders" :checked="old('allow_backorders', $product->allow_backorders)" />
                        <p class="text-xs text-muted">Shows “Available on backorder” instead of “Out of stock” when stock reaches zero.</p>
                    </div>
                </div>
            </x-admin.form-section>

            {{-- Dynamic specifications --}}
            <x-admin.form-section id="specifications" title="Product specifications" icon="cpu" description="Fields change with the product type. Empty fields are hidden in the store.">
                <template x-if="! typeId">
                    <p class="rounded-xl bg-surface p-4 text-sm text-muted ring-1 ring-line">Choose a product type in General information to see its specification fields.</p>
                </template>
                <template x-if="typeId && fields.length === 0">
                    <p class="rounded-xl bg-surface p-4 text-sm text-muted ring-1 ring-line">This product type has no specification fields yet. Add them under Product types.</p>
                </template>

                <template x-for="group in groupedFields" :key="group.name">
                    <fieldset class="rounded-xl border border-line p-4">
                        <legend class="px-2 text-sm font-bold text-ink-900" x-text="group.name"></legend>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <template x-for="field in group.fields" :key="field.id">
                                <div class="flex flex-col gap-1.5" :class="['long_text', 'multi_select'].includes(field.type) && 'sm:col-span-2'">
                                    <label :for="`spec-${field.id}`" class="text-sm font-medium text-ink-800">
                                        <span x-text="field.label"></span><span x-show="field.required" class="text-red-500"> *</span>
                                        <span x-show="field.unit && field.type !== 'measurement'" class="text-xs text-muted" x-text="`(${field.unit})`"></span>
                                    </label>

                                    <template x-if="field.type === 'text'">
                                        <input type="text" :id="`spec-${field.id}`" :name="`specifications[${field.id}][value]`" :value="valueFor(field)" maxlength="255" :required="field.required"
                                            class="h-11 rounded-xl border border-slate-300 px-3 text-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none">
                                    </template>
                                    <template x-if="field.type === 'long_text'">
                                        <textarea :id="`spec-${field.id}`" :name="`specifications[${field.id}][value]`" x-text="valueFor(field)" rows="3" :required="field.required"
                                            class="rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none"></textarea>
                                    </template>
                                    <template x-if="field.type === 'number' || field.type === 'decimal'">
                                        <input type="number" :step="field.type === 'decimal' ? 'any' : '1'" :id="`spec-${field.id}`" :name="`specifications[${field.id}][value]`" :value="valueFor(field)" :required="field.required"
                                            class="h-11 rounded-xl border border-slate-300 px-3 text-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none">
                                    </template>
                                    <template x-if="field.type === 'measurement'">
                                        <div class="flex gap-2">
                                            <input type="text" :id="`spec-${field.id}`" :name="`specifications[${field.id}][value]`" :value="valueFor(field)" maxlength="50" placeholder="e.g. 100–240" :required="field.required"
                                                class="h-11 min-w-0 flex-1 rounded-xl border border-slate-300 px-3 text-sm focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 focus:outline-none">
                                            <input type="text" :name="`specifications[${field.id}][unit]`" :value="unitFor(field)" maxlength="30" :aria-label="`${field.label} unit`"
                                                class="h-11 w-24 rounded-xl border border-slate-300 bg-surface px-3 text-sm focus:border-brand-500 focus:outline-none">
                                        </div>
                                    </template>
                                    <template x-if="field.type === 'boolean'">
                                        <select :id="`spec-${field.id}`" :name="`specifications[${field.id}][value]`" :required="field.required"
                                            class="h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm focus:border-brand-500 focus:outline-none">
                                            <option value="">—</option>
                                            <option value="1" :selected="String(valueFor(field)) === '1'">Yes</option>
                                            <option value="0" :selected="String(valueFor(field)) === '0'">No</option>
                                        </select>
                                    </template>
                                    <template x-if="field.type === 'select'">
                                        <select :id="`spec-${field.id}`" :name="`specifications[${field.id}][value]`" :required="field.required"
                                            class="h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm focus:border-brand-500 focus:outline-none">
                                            <option value="">Choose…</option>
                                            <template x-for="option in field.options" :key="option">
                                                <option :value="option" x-text="option" :selected="valueFor(field) === option"></option>
                                            </template>
                                        </select>
                                    </template>
                                    <template x-if="field.type === 'multi_select'">
                                        <div class="flex flex-wrap gap-2" :id="`spec-${field.id}`">
                                            <template x-for="option in field.options" :key="option">
                                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-surface px-3 py-1.5 text-sm ring-1 ring-line has-checked:bg-brand-50 has-checked:ring-brand-300">
                                                    <input type="checkbox" :name="`specifications[${field.id}][value][]`" :value="option" :checked="isChecked(field, option)" class="accent-brand-600">
                                                    <span x-text="option"></span>
                                                </label>
                                            </template>
                                        </div>
                                    </template>

                                    <p x-show="errorFor(field)" x-text="errorFor(field)" class="text-sm text-red-600"></p>
                                </div>
                            </template>
                        </div>
                    </fieldset>
                </template>
            </x-admin.form-section>

            {{-- Compatibility --}}
            <x-admin.form-section id="compatibility" title="Compatibility" icon="check-circle" description="Equipment models this part is known to fit.">
                <template x-if="compatibilities.length === 0">
                    <p class="text-sm text-muted">No compatible models added. General components can be left empty.</p>
                </template>
                <ul class="space-y-3">
                    <template x-for="(row, index) in compatibilities" :key="index">
                        <li class="rounded-xl border border-line bg-surface/60 p-4">
                            <div class="grid gap-3 sm:grid-cols-3">
                                <template x-for="[key, label] in [['model_number', 'Model number *'], ['manufacturer', 'Manufacturer'], ['equipment_type', 'Equipment type'], ['panel_model', 'Panel model'], ['chassis_number', 'Chassis number'], ['board_number', 'Board number']]" :key="key">
                                    <label class="flex flex-col gap-1 text-xs font-medium text-muted">
                                        <span x-text="label"></span>
                                        <input type="text" :name="`compatibilities[${index}][${key}]`" x-model="row[key]" maxlength="100" :required="key === 'model_number'"
                                            class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-brand-500 focus:outline-none">
                                    </label>
                                </template>
                                <label class="flex flex-col gap-1 text-xs font-medium text-muted sm:col-span-3">
                                    Notes
                                    <input type="text" :name="`compatibilities[${index}][notes]`" x-model="row.notes" maxlength="1000"
                                        class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-brand-500 focus:outline-none">
                                </label>
                            </div>
                            <button type="button" x-on:click="removeCompatibility(index)" class="mt-3 text-xs font-semibold text-red-600 hover:text-red-700">Remove model</button>
                        </li>
                    </template>
                </ul>
                @error('compatibilities.*')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                <x-ui.button type="button" variant="secondary" size="sm" icon="plus" x-on:click="addCompatibility()">Add compatible model</x-ui.button>
            </x-admin.form-section>

            {{-- Images --}}
            <x-admin.form-section id="images" title="Product images" icon="grid" description="JPG, PNG or WebP, at least 200×200 px, up to 5 MB each. The primary image is shown first.">
                @error('images')<x-ui.alert type="error">{{ $message }}</x-ui.alert>@enderror

                <ul class="space-y-3" x-show="images.length">
                    <template x-for="(image, index) in images" :key="image.id">
                        <li class="flex flex-wrap items-center gap-3 rounded-xl border p-3 transition sm:flex-nowrap" :class="image.remove ? 'border-red-200 bg-red-50/60 opacity-70' : 'border-line bg-white'">
                            <input type="hidden" :name="`images[${image.id}][sort_order]`" :value="index">
                            <input type="hidden" :name="`images[${image.id}][remove]`" :value="image.remove ? 1 : 0">
                            <img :src="image.src" alt="" class="size-16 shrink-0 rounded-lg bg-surface object-contain ring-1 ring-line">
                            <label class="flex min-w-0 flex-1 flex-col gap-1 text-xs font-medium text-muted">
                                Alt text
                                <input type="text" :name="`images[${image.id}][alt_text]`" x-model="image.alt" maxlength="255" class="h-9 rounded-lg border border-slate-300 px-3 text-sm focus:border-brand-500 focus:outline-none">
                            </label>
                            <label class="flex items-center gap-1.5 text-xs font-semibold text-ink-800">
                                <input type="radio" name="primary_image" :value="`existing-${image.id}`" x-model="primary" :disabled="image.remove" class="accent-brand-600"> Primary
                            </label>
                            <div class="flex items-center gap-1">
                                <button type="button" x-on:click="moveImage(index, -1)" :disabled="index === 0" class="rounded-lg p-1.5 text-muted hover:bg-surface disabled:opacity-30" aria-label="Move up">↑</button>
                                <button type="button" x-on:click="moveImage(index, 1)" :disabled="index === images.length - 1" class="rounded-lg p-1.5 text-muted hover:bg-surface disabled:opacity-30" aria-label="Move down">↓</button>
                                <button type="button" x-on:click="toggleRemove(image)" class="rounded-lg px-2 py-1.5 text-xs font-semibold" :class="image.remove ? 'text-brand-700 hover:bg-brand-50' : 'text-red-600 hover:bg-red-50'" x-text="image.remove ? 'Undo' : 'Remove'"></button>
                            </div>
                        </li>
                    </template>
                </ul>

                <div>
                    <label for="new_images" class="text-sm font-medium text-ink-800">Add images</label>
                    <input id="new_images" x-ref="newImagesInput" type="file" name="new_images[]" multiple accept="image/jpeg,image/png,image/webp" x-on:change="previewNewImages($event)"
                        class="mt-1.5 block w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-surface p-2 text-sm text-muted file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white">
                    @error('new_images')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    @error('new_images.*')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <ul class="grid gap-3 sm:grid-cols-2" x-show="newImages.length">
                    <template x-for="(image, index) in newImages" :key="image.url">
                        <li class="flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50/50 p-3">
                            <img :src="image.url" alt="" class="size-16 shrink-0 rounded-lg bg-white object-contain ring-1 ring-line">
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <p class="truncate text-xs font-semibold text-emerald-800" x-text="`New: ${image.name}`"></p>
                                <input type="text" :name="`new_image_alts[${index}]`" x-model="image.alt" maxlength="255" placeholder="Alt text" :aria-label="`Alt text for ${image.name}`"
                                    class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-brand-500 focus:outline-none">
                                <div class="flex items-center justify-between">
                                    <label class="flex items-center gap-1.5 text-xs font-semibold text-ink-800">
                                        <input type="radio" name="primary_image" :value="`new-${index}`" x-model="primary" class="accent-brand-600"> Primary
                                    </label>
                                    <button type="button" x-on:click="removeNewImage(index)" class="text-xs font-semibold text-red-600">Remove</button>
                                </div>
                            </div>
                        </li>
                    </template>
                </ul>
            </x-admin.form-section>

            {{-- Shipping --}}
            <x-admin.form-section id="shipping" title="Shipping information" icon="truck">
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-5">
                    <x-ui.input name="weight" type="number" step="0.001" min="0" label="Weight (kg)" :value="$product->weight" />
                    <x-ui.input name="length" type="number" step="0.01" min="0" label="Length (cm)" :value="$product->length" />
                    <x-ui.input name="width" type="number" step="0.01" min="0" label="Width (cm)" :value="$product->width" />
                    <x-ui.input name="height" type="number" step="0.01" min="0" label="Height (cm)" :value="$product->height" />
                    <x-ui.input name="package_type" label="Package type" :value="$product->package_type" placeholder="e.g. Box, Tube" />
                    <x-ui.input name="package_quantity" type="number" min="1" max="50" label="Parcels per unit" :value="$product->package_quantity ?? 1" />
                    <div class="sm:col-span-2 lg:col-span-4">
                        <x-ui.input name="handling_notes" label="Special handling notes" :value="$product->handling_notes" maxlength="255" placeholder="e.g. Keep upright, anti-static bag" />
                    </div>
                    <div class="flex items-end pb-2">
                        <input type="hidden" name="is_fragile" value="0">
                        <x-ui.checkbox name="is_fragile" label="Fragile" :checked="old('is_fragile', $product->is_fragile)" />
                    </div>
                </div>
                <div class="mt-5 grid gap-5 border-t border-line pt-5 sm:grid-cols-3">
                    <div class="flex items-end pb-2">
                        <input type="hidden" name="ships_internationally" value="0">
                        <x-ui.checkbox name="ships_internationally" label="Can be shipped abroad" :checked="old('ships_internationally', $product->ships_internationally ?? true)" />
                    </div>
                    <x-ui.input name="hs_code" label="HS code (customs)" :value="$product->hs_code" maxlength="20" hint="Only if known. Never guess." />
                    <x-ui.select name="country_of_origin" label="Country of origin" :options="config('countries.list')" :selected="$product->country_of_origin" placeholder="Unknown" />
                </div>
            </x-admin.form-section>

            {{-- Warranty --}}
            <x-admin.form-section id="warranty" title="Warranty and condition" icon="shield-check">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.select name="condition" label="Condition *" :options="collect(App\Enums\ProductCondition::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all()" :selected="$product->condition?->value ?? $product->condition" />
                    <x-ui.input name="warranty_months" type="number" min="0" max="240" label="Warranty duration (months)" :value="$product->warranty_months" />
                    <div class="sm:col-span-2">
                        <x-ui.textarea name="warranty_information" label="Warranty description" :value="$product->warranty_information" rows="3" />
                    </div>
                </div>
            </x-admin.form-section>

            {{-- SEO --}}
            <x-admin.form-section id="seo" title="Search engine optimisation" icon="search" description="Optional. Defaults come from the product name and short description.">
                <div class="grid gap-5">
                    <x-ui.input name="seo_title" label="SEO title" :value="$product->seo_title" maxlength="70" hint="Up to 70 characters." />
                    <x-ui.textarea name="meta_description" label="Meta description" :value="$product->meta_description" rows="2" maxlength="320" />
                    <x-ui.input name="canonical_url" type="url" label="Canonical URL" :value="$product->canonical_url" hint="Only set this if another URL is the main version of this page." />
                    <p class="text-xs text-muted">Image alt text is set per image in the Images section.</p>
                </div>
            </x-admin.form-section>
        </div>

        {{-- Publishing sidebar --}}
        <aside class="space-y-6 xl:sticky xl:top-24 xl:self-start">
            <div class="rounded-2xl border border-line bg-white p-5 shadow-card">
                <h2 class="font-bold">Publishing</h2>
                <fieldset class="mt-4 space-y-2">
                    <legend class="sr-only">Status</legend>
                    @foreach (App\Enums\ProductStatus::cases() as $status)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl p-3 ring-1 ring-line has-checked:bg-brand-50 has-checked:ring-brand-300">
                            <input type="radio" name="status" value="{{ $status->value }}" @checked(old('status', $product->status?->value) === $status->value) class="mt-1 accent-brand-600">
                            <span>
                                <span class="block text-sm font-semibold text-ink-900">{{ $status->label() }}</span>
                                <span class="block text-xs text-muted">{{ match ($status->value) { 'draft' => 'Hidden from the store while you work on it.', 'active' => 'Visible in the store and search engines.', 'archived' => 'Hidden and kept for records.' } }}</span>
                            </span>
                        </label>
                    @endforeach
                </fieldset>
                @error('status')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror

                <div class="mt-4 border-t border-line pt-4">
                    <input type="hidden" name="is_featured" value="0">
                    <x-ui.checkbox name="is_featured" label="Feature on the homepage" :checked="old('is_featured', $product->is_featured)" />
                </div>

                <x-ui.button type="submit" class="mt-5 w-full" size="lg">{{ $isEdit ? 'Save changes' : 'Create product' }}</x-ui.button>
            </div>

            @if ($isEdit)
                <div class="rounded-2xl border border-line bg-white p-5 text-sm shadow-card">
                    <dl class="space-y-2">
                        <div class="flex justify-between"><dt class="text-muted">Created</dt><dd>{{ $product->created_at->format('j M Y') }}</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">Updated</dt><dd>{{ $product->updated_at->diffForHumans() }}</dd></div>
                        @if ($product->published_at)
                            <div class="flex justify-between"><dt class="text-muted">First published</dt><dd>{{ $product->published_at->format('j M Y') }}</dd></div>
                        @endif
                    </dl>
                    <div class="mt-4 flex flex-wrap gap-2 border-t border-line pt-4">
                        <x-ui.button type="submit" form="duplicate-product" variant="secondary" size="sm">Duplicate</x-ui.button>
                        @can('delete', $product)
                            <x-ui.button type="submit" form="delete-product" variant="ghost" size="sm" class="!text-red-600 hover:!bg-red-50">Delete</x-ui.button>
                        @endcan
                    </div>
                </div>
            @endif
        </aside>
    </form>

    @if ($isEdit)
        <form id="duplicate-product" method="POST" action="{{ route('admin.products.duplicate', $product) }}" class="hidden">@csrf</form>
        <form id="delete-product" method="POST" action="{{ route('admin.products.destroy', $product) }}" class="hidden"
            x-data x-on:submit="if (! confirm({{ Js::from("Permanently delete {$product->name}? Its images and stock history will also be removed.") }})) $event.preventDefault()">
            @csrf @method('DELETE')
        </form>
    @endif
</x-layouts.admin>
