<?php

namespace Database\Seeders;

use App\Enums\RecordStatus;
use App\Models\ProductType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductTypeSeeder extends Seeder
{
    /**
     * Seed the starter product types and their specification fields.
     */
    public function run(): void
    {
        $types = require database_path('seeders/data/product_types.php');
        $position = 0;

        foreach ($types as $slug => $typeData) {
            $type = ProductType::updateOrCreate(['slug' => $slug], [
                'name' => $typeData['name'],
                'description' => $typeData['description'],
                'status' => RecordStatus::Active,
                'sort_order' => $position++,
            ]);

            foreach ($typeData['fields'] as $fieldPosition => [$label, $fieldType, $unit, $group, $required]) {
                $options = $typeData['fields'][$fieldPosition][5] ?? [];

                $field = $type->specificationFields()->updateOrCreate(['name' => Str::snake(Str::ascii($label))], [
                    'label' => $label,
                    'field_type' => $fieldType,
                    'unit' => $unit,
                    'group' => $group,
                    'is_required' => $required,
                    'sort_order' => $fieldPosition,
                    'status' => RecordStatus::Active,
                ]);

                foreach ($options as $optionPosition => $option) {
                    $field->options()->updateOrCreate(['value' => $option], ['sort_order' => $optionPosition]);
                }
            }
        }
    }
}
