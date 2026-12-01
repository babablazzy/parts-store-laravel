<?php

namespace Tests\Feature\Admin;

use App\Enums\RecordStatus;
use App\Enums\SpecificationFieldType;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\ProductTypeSpecification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicSpecificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_define_a_new_product_type_with_fields_and_options(): void
    {
        $this->actingAs($this->admin)->post(route('admin.product-types.store'), [
            'name' => 'Remote Control',
            'status' => 'active',
            'fields' => [
                ['label' => 'Compatible Brand', 'field_type' => 'select', 'group' => 'Compatibility', 'status' => 'active', 'is_required' => '1', 'options' => "Samsung\nLG\nSony"],
                ['label' => 'Battery Size', 'field_type' => 'text', 'status' => 'active'],
                ['label' => 'Range', 'field_type' => 'measurement', 'unit' => 'm', 'status' => 'active'],
            ],
        ])->assertSessionHasNoErrors();

        $type = ProductType::firstWhere('slug', 'remote-control');
        $fields = $type->specificationFields()->with('options')->get();

        $this->assertSame(['Compatible Brand', 'Battery Size', 'Range'], $fields->pluck('label')->all());
        $this->assertSame('compatible_brand', $fields[0]->name);
        $this->assertTrue($fields[0]->is_required);
        $this->assertSame(['Samsung', 'LG', 'Sony'], $fields[0]->options->pluck('value')->all());
        $this->assertSame('General', $fields[1]->group);
        $this->assertSame('m', $fields[2]->unit);
    }

    public function test_select_fields_need_options(): void
    {
        $this->actingAs($this->admin)->post(route('admin.product-types.store'), [
            'name' => 'Remote Control',
            'status' => 'active',
            'fields' => [['label' => 'Brand', 'field_type' => 'select', 'status' => 'active', 'options' => '']],
        ])->assertSessionHasErrors('fields.0.options');
    }

    public function test_product_form_validates_and_stores_values_by_field_type(): void
    {
        $type = ProductType::factory()->create();
        $field = fn (SpecificationFieldType $fieldType, string $label, ?string $unit = null) => ProductTypeSpecification::factory()
            ->for($type)->ofType($fieldType, $unit)->create(['label' => $label, 'name' => str($label)->snake()]);

        $capacitance = $field(SpecificationFieldType::Decimal, 'Capacitance', 'µF');
        $polarity = $field(SpecificationFieldType::Select, 'Polarity');
        $polarity->options()->createMany([['value' => 'Polarised'], ['value' => 'Non-polarised']]);
        $uses = $field(SpecificationFieldType::MultiSelect, 'Uses');
        $uses->options()->createMany([['value' => 'Audio'], ['value' => 'Power'], ['value' => 'Lighting']]);
        $smd = $field(SpecificationFieldType::Boolean, 'Surface Mount');

        $payload = [
            'name' => 'Capacitor 1000uF', 'sku' => 'CAP-1', 'product_type_id' => $type->id, 'category_id' => Category::factory()->create()->id,
            'price' => '2500', 'currency' => 'NGN', 'condition' => 'new', 'status' => 'active',
        ];

        $this->actingAs($this->admin)->post(route('admin.products.store'), [...$payload, 'specifications' => [
            $capacitance->id => ['value' => 'lots'],
            $polarity->id => ['value' => 'Bipolar'],
        ]])->assertSessionHasErrors(["specifications.{$capacitance->id}.value", "specifications.{$polarity->id}.value"]);

        $this->actingAs($this->admin)->post(route('admin.products.store'), [...$payload, 'specifications' => [
            $capacitance->id => ['value' => '1000'],
            $polarity->id => ['value' => 'Polarised'],
            $uses->id => ['value' => ['Audio', 'Power']],
            $smd->id => ['value' => '0'],
        ]])->assertSessionHasNoErrors();

        $values = Product::firstWhere('sku', 'CAP-1')->specifications()->get()->keyBy('product_type_specification_id');
        $this->assertSame('1000 µF', $values[$capacitance->id]->displayValue());
        $this->assertSame('Polarised', $values[$polarity->id]->value);
        $this->assertSame('Audio, Power', $values[$uses->id]->value);
        $this->assertSame('No', $values[$smd->id]->value);

        $this->get(route('products.show', 'capacitor-1000uf'))
            ->assertOk()
            ->assertSeeInOrder(['Capacitance', '1000 µF', 'Polarity', 'Polarised', 'Uses', 'Audio, Power']);
    }

    public function test_changing_product_type_removes_specifications_from_the_old_type(): void
    {
        $oldField = ProductTypeSpecification::factory()->create();
        $newType = ProductType::factory()->create();
        $newField = ProductTypeSpecification::factory()->for($newType)->create(['label' => 'Pin Count', 'name' => 'pin_count']);
        $product = Product::factory()->create(['product_type_id' => $oldField->product_type_id]);
        $product->specifications()->create(['product_type_specification_id' => $oldField->id, 'key' => $oldField->name, 'label' => $oldField->label, 'value' => 'old']);

        $this->actingAs($this->admin)->put(route('admin.products.update', $product), [
            'name' => $product->name, 'sku' => $product->sku, 'product_type_id' => $newType->id, 'category_id' => $product->category_id,
            'price' => '100', 'currency' => 'NGN', 'condition' => 'new', 'status' => 'active',
            'specifications' => [$newField->id => ['value' => '8']],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Pin Count'], $product->specifications()->pluck('label')->all());
    }

    public function test_removing_a_field_that_products_use_deactivates_it_instead(): void
    {
        $type = ProductType::factory()->create();
        $used = ProductTypeSpecification::factory()->for($type)->create(['label' => 'Used Field']);
        $unused = ProductTypeSpecification::factory()->for($type)->create(['label' => 'Unused Field']);
        $kept = ProductTypeSpecification::factory()->for($type)->create(['label' => 'Kept Field']);
        Product::factory()->create(['product_type_id' => $type->id])->specifications()->create([
            'product_type_specification_id' => $used->id, 'key' => $used->name, 'label' => $used->label, 'value' => 'x',
        ]);

        $this->actingAs($this->admin)->put(route('admin.product-types.update', $type), [
            'name' => $type->name, 'status' => 'active',
            'fields' => [['id' => $kept->id, 'label' => 'Kept Field', 'field_type' => 'text', 'status' => 'active']],
        ])->assertSessionHasNoErrors();

        $this->assertSame(RecordStatus::Inactive, $used->fresh()->status);
        $this->assertModelMissing($unused);
        $this->assertSame(RecordStatus::Active, $kept->fresh()->status);
    }

    public function test_fields_of_another_type_cannot_be_edited_through_this_type(): void
    {
        $type = ProductType::factory()->create();
        $foreignField = ProductTypeSpecification::factory()->create();

        $this->actingAs($this->admin)->put(route('admin.product-types.update', $type), [
            'name' => $type->name, 'status' => 'active',
            'fields' => [['id' => $foreignField->id, 'label' => 'Hijacked', 'field_type' => 'text', 'status' => 'active']],
        ])->assertSessionHasErrors('fields.0.id');

        $this->assertNotSame('Hijacked', $foreignField->fresh()->label);
    }

    public function test_product_types_in_use_cannot_be_deleted(): void
    {
        $type = ProductType::factory()->create();
        Product::factory()->create(['product_type_id' => $type->id]);

        $this->actingAs($this->admin)->delete(route('admin.product-types.destroy', $type))->assertSessionHasErrors('product_type');

        $this->assertModelExists($type);
    }
}
