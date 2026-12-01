<?php

namespace App\Services\Catalogue;

use App\Enums\RecordStatus;
use App\Enums\SpecificationFieldType;
use App\Models\ProductType;
use App\Models\ProductTypeSpecification;
use App\Services\AuditLogger;
use App\Support\SlugGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Lets admins define product types and their specification fields without code changes.
 */
class ProductTypeService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data  Validated product type form data, including "fields".
     */
    public function save(ProductType $type, array $data): ProductType
    {
        $isNew = ! $type->exists;

        DB::transaction(function () use ($type, $data): void {
            $type->fill([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'status' => $data['status'],
                'sort_order' => $data['sort_order'] ?? 0,
            ]);
            $type->slug = SlugGenerator::unique(ProductType::class, filled($data['slug'] ?? null) ? $data['slug'] : $data['name'], $type->id);
            $type->save();

            $this->syncFields($type, $data['fields'] ?? []);
        });

        $this->audit->log($isNew ? 'product_type.created' : 'product_type.updated', $type, ($isNew ? 'Created' : 'Updated')." product type {$type->name}.");

        return $type;
    }

    /**
     * @throws ValidationException
     */
    public function delete(ProductType $type): void
    {
        $productCount = $type->products()->count();

        if ($productCount > 0) {
            throw ValidationException::withMessages([
                'product_type' => "{$productCount} products use this type. Move them to another type or archive the type instead.",
            ]);
        }

        $name = $type->name;
        $type->delete();

        $this->audit->log('product_type.deleted', null, "Deleted product type {$name}.", ['product_type_id' => $type->id]);
    }

    /**
     * Fields missing from the submission are deleted if no product uses them,
     * otherwise deactivated so existing product values are preserved.
     *
     * @param  array<int, array<string, mixed>>  $fields
     */
    private function syncFields(ProductType $type, array $fields): void
    {
        $keptIds = [];
        $usedNames = [];

        foreach (array_values($fields) as $position => $fieldData) {
            $field = isset($fieldData['id'])
                ? $type->specificationFields()->whereKey($fieldData['id'])->firstOrFail()
                : new ProductTypeSpecification(['product_type_id' => $type->id]);

            $name = $field->exists ? $field->name : $this->uniqueFieldName($type, $fieldData['label'], $usedNames);
            $usedNames[] = $name;
            $fieldType = SpecificationFieldType::from($fieldData['field_type']);

            $field->fill([
                'product_type_id' => $type->id,
                'name' => $name,
                'label' => $fieldData['label'],
                'field_type' => $fieldType,
                'unit' => $fieldType->hasUnit() ? ($fieldData['unit'] ?? null) : null,
                'group' => filled($fieldData['group'] ?? null) ? $fieldData['group'] : 'General',
                'is_required' => (bool) ($fieldData['is_required'] ?? false),
                'sort_order' => $position,
                'status' => $fieldData['status'] ?? RecordStatus::Active->value,
            ])->save();

            $this->syncOptions($field, $fieldType->hasOptions() ? $this->parseOptions($fieldData['options'] ?? '') : []);
            $keptIds[] = $field->id;
        }

        $type->specificationFields()->whereNotIn('id', $keptIds)->get()->each(function (ProductTypeSpecification $field): void {
            DB::table('product_specifications')->where('product_type_specification_id', $field->id)->exists()
                ? $field->update(['status' => RecordStatus::Inactive])
                : $field->delete();
        });
    }

    /**
     * @param  array<int, string>  $values
     */
    private function syncOptions(ProductTypeSpecification $field, array $values): void
    {
        $field->options()->whereNotIn('value', $values)->delete();

        foreach ($values as $position => $value) {
            $field->options()->updateOrCreate(['value' => $value], ['sort_order' => $position]);
        }
    }

    /**
     * One option per line; blank lines and duplicates are ignored.
     *
     * @return array<int, string>
     */
    public function parseOptions(string|array|null $options): array
    {
        $lines = is_array($options) ? $options : preg_split('/\R/', (string) $options);

        return collect($lines)->map(fn ($line): string => trim((string) $line))->filter()->unique()->values()->all();
    }

    /**
     * @param  array<int, string>  $taken
     */
    private function uniqueFieldName(ProductType $type, string $label, array $taken): string
    {
        $base = Str::snake(Str::ascii($label)) ?: 'field';
        $name = $base;
        $suffix = 2;

        while (in_array($name, $taken, true) || $type->specificationFields()->where('name', $name)->exists()) {
            $name = "{$base}_{$suffix}";
            $suffix++;
        }

        return $name;
    }
}
