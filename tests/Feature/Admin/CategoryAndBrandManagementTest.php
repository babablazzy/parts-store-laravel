<?php

namespace Tests\Feature\Admin;

use App\Enums\RecordStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesTestImages;
use Tests\TestCase;

class CategoryAndBrandManagementTest extends TestCase
{
    use CreatesTestImages, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_create_a_nested_category_with_an_image(): void
    {
        $parent = Category::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.categories.store'), [
            'name' => 'Power Boards',
            'parent_id' => $parent->id,
            'status' => 'active',
            'seo_title' => 'TV Power Boards',
            'image' => $this->pngUpload(),
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::firstWhere('slug', 'power-boards');
        $this->assertTrue($category->parent->is($parent));
        $this->assertStringStartsWith('local:media/categories/', $category->image_reference);
        $this->get(route('categories.show', $category))->assertSee('<title>TV Power Boards | '.config('store.name').'</title>', false);
    }

    public function test_a_category_cannot_be_moved_under_its_own_descendant(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->for($parent, 'parent')->create();
        $grandchild = Category::factory()->for($child, 'parent')->create();

        $this->actingAs($this->admin)->put(route('admin.categories.update', $parent), [
            'name' => $parent->name, 'status' => 'active', 'parent_id' => $grandchild->id,
        ])->assertSessionHasErrors(['parent_id' => 'A category cannot be placed inside itself or one of its sub-categories.']);

        $this->actingAs($this->admin)->put(route('admin.categories.update', $parent), [
            'name' => $parent->name, 'status' => 'active', 'parent_id' => $parent->id,
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_a_category_with_products_cannot_be_deleted_without_reassignment(): void
    {
        $category = Category::factory()->create();
        Product::factory()->for($category)->create();

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $category))->assertSessionHasErrors('reassign_to');

        $this->assertModelExists($category);
    }

    public function test_deleting_a_category_moves_products_and_sub_categories(): void
    {
        $parent = Category::factory()->create();
        $category = Category::factory()->for($parent, 'parent')->create();
        $child = Category::factory()->for($category, 'parent')->create();
        $target = Category::factory()->create();
        $product = Product::factory()->for($category)->create();

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $category), ['reassign_to' => $target->id])
            ->assertRedirect(route('admin.categories.index'));

        $this->assertModelMissing($category);
        $this->assertSame($target->id, $product->fresh()->category_id);
        $this->assertSame($parent->id, $child->fresh()->parent_id);
    }

    public function test_archiving_a_category_hides_it_from_the_store_and_restoring_brings_it_back(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.categories.archive', $category));
        $this->assertSame(RecordStatus::Archived, $category->fresh()->status);
        $this->get(route('categories.show', $category))->assertNotFound();

        $this->actingAs($this->admin)->patch(route('admin.categories.restore', $category));
        $this->get(route('categories.show', $category))->assertOk();
    }

    public function test_admin_can_create_a_brand_with_a_logo(): void
    {
        $this->actingAs($this->admin)->post(route('admin.brands.store'), [
            'name' => 'Hisense', 'status' => 'active', 'is_featured' => '1', 'logo' => $this->pngUpload('logo.png'),
        ])->assertRedirect(route('admin.brands.index'));

        $brand = Brand::firstWhere('slug', 'hisense');
        $this->assertTrue($brand->is_featured);
        $this->assertNotNull($brand->logoUrl());
        Storage::disk('public')->assertExists(str($brand->logo_reference)->after('local:')->toString());
    }

    public function test_brand_names_must_be_unique(): void
    {
        Brand::factory()->create(['name' => 'Samsung']);

        $this->actingAs($this->admin)->post(route('admin.brands.store'), ['name' => 'Samsung', 'status' => 'active'])
            ->assertSessionHasErrors('name');
    }

    public function test_a_brand_with_products_needs_explicit_handling_before_deletion(): void
    {
        $brand = Brand::factory()->create();
        $product = Product::factory()->for($brand)->create();

        $this->actingAs($this->admin)->delete(route('admin.brands.destroy', $brand))->assertSessionHasErrors('reassign_to');
        $this->assertModelExists($brand);

        $this->actingAs($this->admin)->delete(route('admin.brands.destroy', $brand), ['reassign_to' => 'none'])->assertRedirect();
        $this->assertModelMissing($brand);
        $this->assertNull($product->fresh()->brand_id);
    }

    public function test_deleting_a_brand_can_move_products_to_another_brand(): void
    {
        $brand = Brand::factory()->create();
        $target = Brand::factory()->create();
        $product = Product::factory()->for($brand)->create();

        $this->actingAs($this->admin)->delete(route('admin.brands.destroy', $brand), ['reassign_to' => (string) $target->id]);

        $this->assertSame($target->id, $product->fresh()->brand_id);
    }

    public function test_archived_brands_are_hidden_from_the_store(): void
    {
        $brand = Brand::factory()->create();

        $this->actingAs($this->admin)->patch(route('admin.brands.archive', $brand));

        $this->get(route('brands.show', $brand))->assertNotFound();
    }

    public function test_category_and_brand_admin_pages_render(): void
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();

        $this->actingAs($this->admin)->get(route('admin.categories.index'))->assertOk()->assertSee($category->name);
        $this->actingAs($this->admin)->get(route('admin.categories.edit', $category))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.brands.index'))->assertOk()->assertSee($brand->name);
        $this->actingAs($this->admin)->get(route('admin.brands.edit', $brand))->assertOk();
    }
}
