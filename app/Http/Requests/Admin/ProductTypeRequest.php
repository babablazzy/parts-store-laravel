<?php

namespace App\Http\Requests\Admin;

use App\Enums\RecordStatus;
use App\Enums\SpecificationFieldType;
use App\Models\ProductType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-catalogue-structure');
    }

    protected function prepareForValidation(): void
    {
        $fields = collect($this->input('fields', []))
            ->map(fn ($field) => is_array($field) ? [...$field, 'is_required' => filter_var($field['is_required'] ?? false, FILTER_VALIDATE_BOOLEAN)] : $field)
            ->values()
            ->all();

        $this->merge(['fields' => $fields]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $type = $this->route('product_type');
        $typeId = $type instanceof ProductType ? $type->id : null;

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('product_types', 'name')->ignore($typeId)],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('product_types', 'slug')->ignore($typeId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(array_keys(RecordStatus::formOptions()))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'fields' => ['nullable', 'array', 'max:60'],
            'fields.*.id' => ['nullable', 'integer', Rule::exists('product_type_specifications', 'id')->where('product_type_id', $typeId ?? 0)],
            'fields.*.label' => ['required', 'string', 'max:100', 'distinct:ignore_case'],
            'fields.*.field_type' => ['required', Rule::enum(SpecificationFieldType::class)],
            'fields.*.unit' => ['nullable', 'string', 'max:30'],
            'fields.*.group' => ['nullable', 'string', 'max:100'],
            'fields.*.is_required' => ['boolean'],
            'fields.*.status' => ['required', Rule::in(array_keys(RecordStatus::formOptions()))],
            'fields.*.options' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'fields.*.label' => 'field label',
            'fields.*.field_type' => 'field type',
        ];
    }

    /**
     * Select fields need options, and options may not contain the multi-value separator.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ($this->input('fields', []) as $index => $field) {
                    $fieldType = SpecificationFieldType::tryFrom($field['field_type'] ?? '');

                    if (! $fieldType?->hasOptions()) {
                        continue;
                    }

                    $options = collect(preg_split('/\R/', (string) ($field['options'] ?? '')))->map(fn ($option) => trim($option))->filter();

                    if ($options->isEmpty()) {
                        $validator->errors()->add("fields.{$index}.options", "Add at least one option for \"{$field['label']}\".");
                    }

                    if ($options->contains(fn ($option) => str_contains($option, SpecificationFieldType::MULTI_VALUE_SEPARATOR))) {
                        $validator->errors()->add("fields.{$index}.options", 'Options cannot contain a comma followed by a space.');
                    }
                }
            },
        ];
    }
}
