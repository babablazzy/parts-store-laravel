<?php

namespace Database\Factories;

use App\Enums\RecordStatus;
use App\Enums\SpecificationFieldType;
use App\Models\ProductType;
use App\Models\ProductTypeSpecification;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProductTypeSpecification>
 */
class ProductTypeSpecificationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $label = Str::title(fake()->unique()->words(2, true));

        return [
            'product_type_id' => ProductType::factory(),
            'name' => Str::snake($label),
            'label' => $label,
            'field_type' => SpecificationFieldType::Text,
            'group' => 'General',
            'is_required' => false,
            'sort_order' => 0,
            'status' => RecordStatus::Active,
        ];
    }

    public function ofType(SpecificationFieldType $type, ?string $unit = null): static
    {
        return $this->state(fn (): array => ['field_type' => $type, 'unit' => $unit]);
    }

    public function required(): static
    {
        return $this->state(fn (): array => ['is_required' => true]);
    }

    /**
     * @param  array<int, string>  $values
     */
    public function withOptions(array $values): static
    {
        return $this->afterCreating(function (ProductTypeSpecification $field) use ($values): void {
            foreach ($values as $position => $value) {
                $field->options()->create(['value' => $value, 'sort_order' => $position]);
            }
        });
    }
}
