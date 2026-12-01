@php
    $isEdit = $type->exists;
    $fieldRows = old('fields', $fields);
@endphp

<x-layouts.admin :title="$isEdit ? 'Edit product type' : 'New product type'" :subtitle="$isEdit ? $type->name : 'Define a type of electronics part and the specifications it needs.'"
    :breadcrumbs="[['label' => 'Product types', 'url' => route('admin.product-types.index')], ['label' => $isEdit ? 'Edit' : 'New']]">

    <form method="POST" action="{{ $isEdit ? route('admin.product-types.update', $type) : route('admin.product-types.store') }}"
        x-data="productTypeForm({ fields: @js(array_values($fieldRows)), fieldTypes: @js(App\Enums\SpecificationFieldType::options()) })"
        class="space-y-6">
        @csrf
        @if ($isEdit) @method('PUT') @endif

        <x-admin.form-section title="Type details" icon="cpu">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input name="name" label="Name *" :value="$type->name" required maxlength="255" placeholder="e.g. TV Power Board" />
                <x-ui.input name="slug" label="Slug" :value="$type->slug" hint="Leave blank to generate from the name." />
                <x-ui.select name="status" label="Status" :options="App\Enums\RecordStatus::formOptions()" :selected="$type->status?->value" />
                <x-ui.input name="sort_order" type="number" min="0" label="Sort order" :value="$type->sort_order ?? 0" />
                <div class="sm:col-span-2"><x-ui.textarea name="description" label="Description" :value="$type->description" rows="2" /></div>
            </div>
        </x-admin.form-section>

        <x-admin.form-section title="Specification fields" icon="filter" description="These fields appear on the product form when this type is selected, in this order.">
            <template x-if="fields.length === 0">
                <p class="rounded-xl bg-surface p-4 text-sm text-muted ring-1 ring-line">No fields yet. Add the specifications a customer needs to choose the right part.</p>
            </template>

            <ul class="space-y-3" x-ref="fieldList">
                <template x-for="(field, index) in fields" :key="field.key">
                    <li class="rounded-xl border border-line bg-surface/50 p-4" :class="field.status === 'inactive' && 'opacity-60'">
                        <input type="hidden" :name="`fields[${index}][id]`" :value="field.id ?? ''" :disabled="! field.id">
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12">
                            <label class="flex flex-col gap-1 text-xs font-medium text-muted lg:col-span-4">
                                Label *
                                <input type="text" :name="`fields[${index}][label]`" x-model="field.label" required maxlength="100" placeholder="e.g. Input Voltage"
                                    class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-brand-500 focus:outline-none">
                            </label>
                            <label class="flex flex-col gap-1 text-xs font-medium text-muted lg:col-span-3">
                                Field type
                                <select :name="`fields[${index}][field_type]`" x-model="field.field_type" class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-brand-500 focus:outline-none">
                                    <template x-for="(label, value) in fieldTypes" :key="value">
                                        <option :value="value" x-text="label" :selected="value === field.field_type"></option>
                                    </template>
                                </select>
                            </label>
                            <label class="flex flex-col gap-1 text-xs font-medium text-muted lg:col-span-2">
                                Group
                                <input type="text" :name="`fields[${index}][group]`" x-model="field.group" maxlength="100" placeholder="General"
                                    class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-brand-500 focus:outline-none">
                            </label>
                            <label class="flex flex-col gap-1 text-xs font-medium text-muted lg:col-span-3" x-show="hasUnit(field)">
                                Unit
                                <input type="text" :name="`fields[${index}][unit]`" x-model="field.unit" maxlength="30" placeholder="e.g. V, mm, µF"
                                    class="h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm focus:border-brand-500 focus:outline-none">
                            </label>
                            <label class="flex flex-col gap-1 text-xs font-medium text-muted sm:col-span-2 lg:col-span-12" x-show="hasOptions(field)">
                                Options (one per line) *
                                <textarea :name="`fields[${index}][options]`" x-model="field.options" rows="3" :disabled="! hasOptions(field)"
                                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-brand-500 focus:outline-none"></textarea>
                            </label>
                        </div>
                        <div class="mt-3 flex flex-wrap items-center gap-4 text-xs">
                            <label class="flex items-center gap-1.5 font-semibold text-ink-800">
                                <input type="hidden" :name="`fields[${index}][is_required]`" value="0">
                                <input type="checkbox" :name="`fields[${index}][is_required]`" value="1" x-model="field.is_required" class="accent-brand-600"> Required
                            </label>
                            <label class="flex items-center gap-1.5 font-semibold text-ink-800">
                                Status
                                <select :name="`fields[${index}][status]`" x-model="field.status" class="h-8 rounded-lg border border-slate-300 bg-white px-2 text-xs">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </label>
                            <div class="ml-auto flex items-center gap-1">
                                <button type="button" x-on:click="move(index, -1)" :disabled="index === 0" class="rounded-lg p-1.5 text-muted hover:bg-white disabled:opacity-30" aria-label="Move up">↑</button>
                                <button type="button" x-on:click="move(index, 1)" :disabled="index === fields.length - 1" class="rounded-lg p-1.5 text-muted hover:bg-white disabled:opacity-30" aria-label="Move down">↓</button>
                                <button type="button" x-on:click="removeField(index)" class="rounded-lg px-2 py-1.5 font-semibold text-red-600 hover:bg-red-50">Remove</button>
                            </div>
                        </div>
                    </li>
                </template>
            </ul>

            @foreach ($errors->get('fields.*') as $messages)
                <p class="text-sm text-red-600">{{ $messages[0] }}</p>
            @endforeach

            <x-ui.button type="button" variant="secondary" size="sm" icon="plus" x-on:click="addField()">Add field</x-ui.button>
            <p class="text-xs text-muted">Removing a field that products already use deactivates it instead, so existing product values are kept.</p>
        </x-admin.form-section>

        <div class="flex flex-wrap gap-3">
            <x-ui.button type="submit" size="lg">{{ $isEdit ? 'Save product type' : 'Create product type' }}</x-ui.button>
            @if ($isEdit && $type->products_count === 0)
                <x-ui.button type="submit" form="delete-type" variant="ghost" class="!text-red-600 hover:!bg-red-50">Delete type</x-ui.button>
            @endif
        </div>
    </form>

    @if ($isEdit && $type->products_count === 0)
        <form id="delete-type" method="POST" action="{{ route('admin.product-types.destroy', $type) }}" x-data x-on:submit="if (! confirm('Delete this product type?')) $event.preventDefault()">
            @csrf @method('DELETE')
        </form>
    @endif
</x-layouts.admin>
