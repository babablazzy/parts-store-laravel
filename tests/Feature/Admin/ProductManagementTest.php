<?php

namespace Tests\Feature\Admin;

use App\Enums\InventoryMovementType;
use App\Enums\ProductStatus;
use App\Enums\SpecificationFieldType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductType;
use App\Models\ProductTypeSpecification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesTestImages;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use CreatesTestImages, RefreshDatabase;

    private User $admin;

    private ProductType $type;

    private ProductTypeSpecification $inputVoltage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');

        $this->admin = User::factory()->admin()->create();
        $this->type = ProductType::factory()->create(['name' => 'TV Power Board']);
        $this->inputVoltage = ProductTypeSpecification::factory()->for($this->type)
            ->ofType(SpecificationFieldType::Measurement, 'VAC')
            ->create(['name' => 'input_voltage', 'label' => 'Input Voltage', 'group' => 'Electrical']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'name' => 'LG 43in Power Board EAX67209001',
            'sku' => 'PWB-LG-001',
            'mpn' => 'EAX67209001',
            'product_type_id' => $this->type->id,
            'category_id' => Category::factory()->create()->id,
            'brand_id' => Brand::factory()->create()->id,
            'price' => '42500',
            'cost_price' => '30000',
            'currency' => 'NGN',
            'stock_quantity' => 12,
            'condition' => 'new',
            'status' => 'draft',
            'specifications' => [$this->inputVoltage->id => ['value' => '100–240', 'unit' => 'VAC']],
            'compatibilities' => [['manufacturer' => 'LG', 'model_number' => '43UK6300PVB']],
            ...$overrides,
        ];
    }

    public function test_admin_can_create_a_product_with_specifications_compatibility_images_and_opening_stock(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.products.store'), $this->validPayload([
            'new_images' => [$this->pngUpload('front.png'), $this->pngUpload('label.png')],
            'new_image_alts' => ['Front of the board', 'Part label'],
            'primary_image' => 'new-1',
        ]));

        $product = Product::firstWhere('sku', 'PWB-LG-001');
        $response->assertRedirect(route('admin.products.edit', $product));

        $this->assertSame('lg-43in-power-board-eax67209001', $product->slug);
        $this->assertSame(12, $product->stock_quantity);
        $this->assertSame('100–240', $product->specifications()->first()->value);
        $this->assertSame($this->inputVoltage->id, $product->specifications()->first()->product_type_specification_id);
        $this->assertSame('43UK6300PVB', $product->compatibilities()->first()->model_number);

        $images = $product->images()->get();
        $this->assertCount(2, $images);
        $this->assertSame('Part label', $images->first()->alt_text, 'The chosen primary image is first.');
        $this->assertSame('local', $images->first()->disk);
        Storage::disk('public')->assertExists($images->first()->path);

        $this->assertDatabaseHas('inventory_movements', [
            'product_id' => $product->id,
            'type' => InventoryMovementType::OpeningStock->value,
            'quantity_change' => 12,
            'new_quantity' => 12,
            'user_id' => $this->admin->id,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.created', 'auditable_id' => $product->id]);
    }

    public function test_sku_must_be_unique(): void
    {
        Product::factory()->create(['sku' => 'PWB-LG-001']);

        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->validPayload())
            ->assertSessionHasErrors(['sku' => 'The sku has already been taken.']);
    }

    public function test_explicit_slug_must_be_unique(): void
    {
        Product::factory()->create(['slug' => 'taken-slug']);

        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->validPayload(['slug' => 'taken-slug']))
            ->assertSessionHasErrors('slug');
    }

    public function test_generated_slugs_are_made_unique(): void
    {
        Product::factory()->create(['slug' => 'lg-43in-power-board-eax67209001']);

        $this->actingAs($this->admin)->post(route('admin.products.store'), $this->validPayload());

        $this->assertSame('lg-43in-power-board-eax67209001-2', Product::firstWhere('sku', 'PWB-LG-001')->slug);
    }

    public function test_sale_price_must_be_lower_than_the_price(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->validPayload(['sale_price' => '50000']))
            ->assertSessionHasErrors(['sale_price' => 'The sale price must be lower than the selling price.']);
    }

    public function test_required_specification_fields_are_enforced_by_the_server(): void
    {
        $this->inputVoltage->update(['is_required' => true]);

        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->validPayload(['specifications' => []]))
            ->assertSessionHasErrors(["specifications.{$this->inputVoltage->id}.value" => 'The Input Voltage field is required.']);
    }

    public function test_uploads_must_be_images(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.products.store'), $this->validPayload([
                'new_images' => [UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;')],
            ]))
            ->assertSessionHasErrors('new_images.0');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_admin_can_edit_a_product_and_the_old_slug_redirects(): void
    {
        $product = Product::factory()->create(['slug' => 'old-slug', 'product_type_id' => $this->type->id]);

        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), $this->validPayload([
                'sku' => $product->sku,
                'slug' => 'new-slug',
                'status' => 'active',
                'stock_quantity' => null,
            ]))
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertSame('new-slug', $product->fresh()->slug);

        $this->get('/product/old-slug')->assertRedirect(route('products.show', 'new-slug'))->assertStatus(301);
        $this->get('/product/new-slug')->assertOk();
    }

    public function test_stock_cannot_be_changed_through_the_edit_form(): void
    {
        $product = Product::factory()->create(['product_type_id' => $this->type->id]);

        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), $this->validPayload(['sku' => $product->sku, 'stock_quantity' => 999]))
            ->assertSessionHasErrors(['stock_quantity' => 'Change stock with an inventory adjustment so the change is recorded.']);
    }

    public function test_images_from_another_product_cannot_be_changed_or_removed(): void
    {
        $product = Product::factory()->create(['product_type_id' => $this->type->id]);
        $otherImage = ProductImage::factory()->for(Product::factory())->create();

        $this->actingAs($this->admin)
            ->put(route('admin.products.update', $product), $this->validPayload([
                'sku' => $product->sku,
                'stock_quantity' => null,
                'images' => [$otherImage->id => ['remove' => 1]],
            ]))
            ->assertSessionHasErrors(['images' => 'One or more images do not belong to this product.']);

        $this->assertModelExists($otherImage);
    }

    public function test_removing_an_image_deletes_its_file_but_keeps_files_shared_with_a_duplicate(): void
    {
        $product = Product::factory()->create(['product_type_id' => $this->type->id]);
        Storage::disk('public')->put('media/products/shared.png', 'image');
        Storage::disk('public')->put('media/products/own.png', 'image');
        $shared = $product->images()->create(['disk' => 'local', 'path' => 'media/products/shared.png', 'url' => '/storage/media/products/shared.png']);
        $own = $product->images()->create(['disk' => 'local', 'path' => 'media/products/own.png', 'url' => '/storage/media/products/own.png', 'sort_order' => 1]);
        ProductImage::factory()->for(Product::factory())->create(['disk' => 'local', 'path' => 'media/products/shared.png']);

        $this->actingAs($this->admin)->put(route('admin.products.update', $product), $this->validPayload([
            'sku' => $product->sku,
            'stock_quantity' => null,
            'images' => [$shared->id => ['remove' => 1], $own->id => ['remove' => 1]],
        ]))->assertSessionHasNoErrors();

        $this->assertModelMissing($own);
        $this->assertModelMissing($shared);
        Storage::disk('public')->assertMissing('media/products/own.png');
        Storage::disk('public')->assertExists('media/products/shared.png');
    }

    public function test_images_can_be_reordered_and_relabelled(): void
    {
        $product = Product::factory()->create(['product_type_id' => $this->type->id]);
        $first = ProductImage::factory()->for($product)->create(['sort_order' => 0]);
        $second = ProductImage::factory()->for($product)->create(['sort_order' => 1]);

        $this->actingAs($this->admin)->put(route('admin.products.update', $product), $this->validPayload([
            'sku' => $product->sku,
            'stock_quantity' => null,
            'images' => [$first->id => ['sort_order' => 1, 'alt_text' => 'Back'], $second->id => ['sort_order' => 0, 'alt_text' => 'Front']],
        ]))->assertSessionHasNoErrors();

        $this->assertSame([$second->id, $first->id], $product->images()->pluck('id')->all());
        $this->assertSame('Front', $second->fresh()->alt_text);
    }

    public function test_publishing_unpublishing_and_archiving(): void
    {
        $product = Product::factory()->draft()->create();

        $this->actingAs($this->admin)->patch(route('admin.products.status', $product), ['status' => 'active']);
        $this->assertSame(ProductStatus::Active, $product->fresh()->status);
        $this->assertNotNull($product->fresh()->published_at);
        $this->get(route('products.show', $product))->assertOk();

        $this->patch(route('admin.products.status', $product), ['status' => 'draft']);
        $this->get(route('products.show', $product))->assertNotFound();

        $this->patch(route('admin.products.status', $product), ['status' => 'archived']);
        $this->assertSame(ProductStatus::Archived, $product->fresh()->status);
        $this->get(route('products.show', $product))->assertStatus(410);
        $this->get(route('sitemap'))->assertDontSee(route('products.show', $product), false);
    }

    public function test_duplicating_creates_a_draft_copy_with_a_new_sku(): void
    {
        $product = Product::factory()->create(['sku' => 'ABC-1', 'product_type_id' => $this->type->id]);
        $product->specifications()->create(['product_type_specification_id' => $this->inputVoltage->id, 'key' => 'input_voltage', 'label' => 'Input Voltage', 'value' => '240']);

        $this->actingAs($this->admin)->post(route('admin.products.duplicate', $product));

        $copy = Product::query()->whereKeyNot($product->id)->sole();
        $this->assertSame('ABC-1-COPY1', $copy->sku);
        $this->assertSame(ProductStatus::Draft, $copy->status);
        $this->assertSame(0, $copy->stock_quantity);
        $this->assertSame('240', $copy->specifications()->first()->value);
    }

    public function test_bulk_actions_apply_to_selected_products(): void
    {
        $products = Product::factory()->count(3)->draft()->create();

        $this->actingAs($this->admin)
            ->post(route('admin.products.bulk'), ['action' => 'publish', 'ids' => $products->take(2)->pluck('id')->all()])
            ->assertSessionHas('toast');

        $this->assertSame(['active', 'active', 'draft'], $products->map(fn ($product) => $product->fresh()->status->value)->all());
    }

    public function test_bulk_delete_is_admin_only(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.products.bulk'), ['action' => 'delete', 'ids' => [$product->id]])
            ->assertForbidden();

        $this->assertModelExists($product);
    }

    public function test_product_list_filters_and_searches_on_the_server(): void
    {
        $match = Product::factory()->create(['name' => 'Matching Board', 'stock_quantity' => 0]);
        Product::factory()->create(['name' => 'Other Board', 'stock_quantity' => 30]);

        $this->actingAs($this->admin)
            ->get(route('admin.products.index', ['q' => 'Matching', 'stock' => 'out_of_stock']))
            ->assertOk()
            ->assertSee('Matching Board')
            ->assertDontSee('Other Board');
    }

    public function test_deleting_a_product_removes_it(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.products.destroy', $product))->assertRedirect(route('admin.products.index'));

        $this->assertModelMissing($product);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.deleted']);
    }

    public function test_product_form_pages_render(): void
    {
        $product = Product::factory()->create(['product_type_id' => $this->type->id]);

        $this->actingAs($this->admin)->get(route('admin.products.create'))->assertOk()->assertSee('Product specifications');
        $this->actingAs($this->admin)->get(route('admin.products.edit', $product))->assertOk()->assertSee($product->sku);
        $this->actingAs($this->admin)->get(route('admin.products.show', $product))->assertOk()->assertSee('Stock history');
    }
}
