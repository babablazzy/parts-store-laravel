<?php

namespace App\Services\Catalogue;

use App\Enums\SpecificationFieldType;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\ProductTypeSpecification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;

/**
 * Validates and stores product specification values against the field
 * definitions of the product's type.
 *
 * Form input shape: specifications[{field id}][value] (array for multi-select)
 * and specifications[{field id}][unit] for measurement fields.
 */
class ProductSpecificationService
{
    /**
     * @return Collection<int, ProductTypeSpecification>
     */
    public function fieldsFor(?ProductType $type): Collection
    {
        return $type?->activeSpecificationFields()->with('options')->get() ?? new Collection;
    }

    /**
     * Validation rules for the given type's specification fields.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(?ProductType $type): array
    {
        $rules = ['specifications' => ['nullable', 'array']];

        foreach ($this->fieldsFor($type) as $field) {
            $key = "specifications.{$field->id}.value";
            $presence = $field->is_required ? 'required' : 'nullable';
            $options = $field->options->pluck('value')->all();

            $rules[$key] = match ($field->field_type) {
                SpecificationFieldType::Text => [$presence, 'string', 'max:255'],
                SpecificationFieldType::LongText => [$presence, 'string', 'max:5000'],
                SpecificationFieldType::Number => [$presence, 'integer', 'between:-1000000000,1000000000'],
                SpecificationFieldType::Decimal => [$presence, 'numeric', 'between:-1000000000,1000000000'],
                SpecificationFieldType::Boolean => [$presence, 'boolean'],
                SpecificationFieldType::Select => [$presence, 'string', Rule::in($options)],
                SpecificationFieldType::MultiSelect => [$field->is_required ? 'required' : 'nullable', 'array'],
                SpecificationFieldType::Measurement => [$presence, 'string', 'max:50'],
            };

            if ($field->field_type === SpecificationFieldType::MultiSelect) {
                $rules["{$key}.*"] = ['string', Rule::in($options)];
            }

            if ($field->field_type === SpecificationFieldType::Measurement) {
                $rules["specifications.{$field->id}.unit"] = ['nullable', 'string', 'max:30'];
            }
        }

        return $rules;
    }

    /**
     * Human-readable attribute names for validation messages.
     *
     * @return array<string, string>
     */
    public function attributes(?ProductType $type): array
    {
        return $this->fieldsFor($type)
            ->mapWithKeys(fn (ProductTypeSpecification $field): array => ["specifications.{$field->id}.value" => $field->label])
            ->all();
    }

    /**
     * Replace the product's specification values with the submitted ones.
     * Values from a previous product type are removed.
     *
     * @param  array<int|string, array{value?: mixed, unit?: ?string}>  $input
     */
    public function sync(Product $product, ?ProductType $type, array $input): void
    {
        $fields = $this->fieldsFor($type);

        $product->specifications()
            ->where(fn ($query) => $query->whereNull('product_type_specification_id')
                ->orWhereNotIn('product_type_specification_id', $fields->modelKeys()))
            ->delete();

        foreach ($fields as $field) {
            $submitted = $input[$field->id] ?? [];
            $value = $this->normalise($field, $submitted['value'] ?? null);

            if ($value === null) {
                $product->specifications()->where('product_type_specification_id', $field->id)->delete();

                continue;
            }

            $product->specifications()->updateOrCreate(
                ['product_type_specification_id' => $field->id],
                [
                    'key' => $field->name,
                    'label' => $field->label,
                    'group' => $field->group,
                    'value' => $value,
                    'unit' => $this->unitFor($field, $submitted['unit'] ?? null),
                    'sort_order' => $field->sort_order,
                ],
            );
        }
    }

    /**
     * Current values keyed by field id, in the shape the form expects.
     *
     * @return array<int, array{value: string|array<int, string>, unit: ?string}>
     */
    public function formValues(Product $product): array
    {
        return $product->specifications()
            ->whereNotNull('product_type_specification_id')
            ->with('field')
            ->get()
            ->mapWithKeys(function ($specification): array {
                $value = match ($specification->field?->field_type) {
                    SpecificationFieldType::MultiSelect => explode(SpecificationFieldType::MULTI_VALUE_SEPARATOR, $specification->value),
                    SpecificationFieldType::Boolean => $specification->value === 'Yes' ? '1' : '0',
                    default => $specification->value,
                };

                return [$specification->product_type_specification_id => ['value' => $value, 'unit' => $specification->unit]];
            })
            ->all();
    }

    private function normalise(ProductTypeSpecification $field, mixed $value): ?string
    {
        if ($value === null || $value === '' || $value === []) {
            return null;
        }

        return match ($field->field_type) {
            SpecificationFieldType::Boolean => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No',
            SpecificationFieldType::MultiSelect => implode(SpecificationFieldType::MULTI_VALUE_SEPARATOR, array_values((array) $value)),
            default => trim((string) $value),
        };
    }

    private function unitFor(ProductTypeSpecification $field, ?string $submittedUnit): ?string
    {
        return match ($field->field_type) {
            SpecificationFieldType::Measurement => filled($submittedUnit) ? trim($submittedUnit) : $field->unit,
            SpecificationFieldType::Number, SpecificationFieldType::Decimal => $field->unit,
            default => null,
        };
    }
}
