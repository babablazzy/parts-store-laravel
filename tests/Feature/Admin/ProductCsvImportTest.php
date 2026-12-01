<?php

namespace Tests\Feature\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductCsvImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();

        Category::factory()->create(['name' => 'Power Boards', 'slug' => 'power-boards']);
        Brand::factory()->create(['name' => 'LG', 'slug' => 'lg']);
        ProductType::factory()->create(['name' => 'TV Power Board', 'slug' => 'tv-power-board']);
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    private function csv(array $rows, ?array $header = null): UploadedFile
    {
        $header ??= ['sku', 'name', 'mpn', 'brand', 'category', 'product_type', 'price', 'cost_price', 'stock_quantity', 'description', 'status'];
        $lines = array_map(fn (array $row): string => implode(',', array_map(fn ($cell) => '"'.str_replace('"', '""', $cell).'"', $row)), [$header, ...$rows]);

        return UploadedFile::fake()->createWithContent('products.csv', implode("\n", $lines));
    }

    public function test_template_and_export_can_be_downloaded(): void
    {
        Product::factory()->create(['sku' => 'EXPORT-1', 'name' => '=HYPERLINK("http://evil")']);

        $this->actingAs($this->admin)->get(route('admin.imports.template'))
            ->assertOk()
            ->assertDownload('product-import-template.csv');

        $export = $this->actingAs($this->admin)->get(route('admin.exports.products'));
        $export->assertOk();
        $content = $export->streamedContent();

        $this->assertStringContainsString('EXPORT-1', $content);
        $this->assertStringContainsString("'=HYPERLINK", $content, 'Formula-like cells are escaped.');
    }

    public function test_preview_reports_invalid_rows_without_saving_anything(): void
    {
        Product::factory()->create(['sku' => 'EXISTING-1']);

        $response = $this->actingAs($this->admin)->post(route('admin.imports.preview'), [
            'mode' => 'create_only',
            'file' => $this->csv([
                ['NEW-1', 'Good Board', 'M1', 'LG', 'Power Boards', 'TV Power Board', '1000', '700', '5', 'Fine', 'active'],
                ['NEW-2', 'Bad Category', '', '', 'Nope', 'TV Power Board', '1000', '', '', '', ''],
                ['NEW-1', 'Duplicate In File', '', '', 'Power Boards', 'TV Power Board', '1000', '', '', '', ''],
                ['EXISTING-1', 'Existing Sku', '', '', 'Power Boards', 'TV Power Board', '1000', '', '', '', ''],
                ['NEW-3', 'Bad Price', '', '', 'Power Boards', 'TV Power Board', 'free', '', '', '', ''],
            ]),
        ]);

        $response->assertOk()
            ->assertSee('Unknown category &quot;Nope&quot;.', false)
            ->assertSee('Duplicate SKU NEW-1 (also on line 2).')
            ->assertSee('SKU EXISTING-1 already exists.')
            ->assertSee('The price field must be a number.')
            ->assertViewHas('validCount', 1)
            ->assertViewHas('invalidCount', 4);

        $this->assertDatabaseMissing('products', ['sku' => 'NEW-1']);
    }

    public function test_confirming_requires_explicitly_skipping_invalid_rows(): void
    {
        $this->actingAs($this->admin)->post(route('admin.imports.preview'), [
            'mode' => 'create_only',
            'file' => $this->csv([
                ['NEW-1', 'Good Board', '', 'LG', 'Power Boards', 'TV Power Board', '1000', '', '5', '', 'active'],
                ['NEW-2', 'Bad Category', '', '', 'Nope', 'TV Power Board', '1000', '', '', '', ''],
            ]),
        ]);

        $this->post(route('admin.imports.store'))->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('products', ['sku' => 'NEW-1']);

        $this->post(route('admin.imports.preview'), [
            'mode' => 'create_only',
            'file' => $this->csv([
                ['NEW-1', 'Good Board', '', 'LG', 'Power Boards', 'TV Power Board', '1000', '', '5', '', 'active'],
                ['NEW-2', 'Bad Category', '', '', 'Nope', 'TV Power Board', '1000', '', '', '', ''],
            ]),
        ]);

        $this->post(route('admin.imports.store'), ['skip_invalid' => 1])
            ->assertRedirect(route('admin.imports.create'))
            ->assertSessionHas('import_summary', ['created' => 1, 'updated' => 0, 'skipped' => 1]);

        $product = Product::firstWhere('sku', 'NEW-1');
        $this->assertSame(5, $product->stock_quantity);
        $this->assertSame('LG', $product->brand->name);
        $this->assertDatabaseHas('inventory_movements', ['product_id' => $product->id, 'type' => 'import', 'new_quantity' => 5]);
        $this->assertSame([], Storage::disk('local')->allFiles('imports'), 'The uploaded file is removed after import.');
    }

    public function test_update_mode_updates_existing_products_only_when_chosen(): void
    {
        $product = Product::factory()->create(['sku' => 'EXISTING-1', 'price' => '1000.00', 'stock_quantity' => 3]);

        $this->actingAs($this->admin)->post(route('admin.imports.preview'), [
            'mode' => 'update_existing',
            'file' => $this->csv([['EXISTING-1', 'Renamed Board', '', '', 'Power Boards', 'TV Power Board', '1500', '', '9', '', '']]),
        ])->assertOk()->assertSee('Update');

        $this->post(route('admin.imports.store'))->assertSessionHas('import_summary', ['created' => 0, 'updated' => 1, 'skipped' => 0]);

        $product->refresh();
        $this->assertSame('Renamed Board', $product->name);
        $this->assertSame('1500.00', $product->price);
        $this->assertSame(9, $product->stock_quantity);
        $this->assertDatabaseHas('inventory_movements', ['product_id' => $product->id, 'previous_quantity' => 3, 'new_quantity' => 9]);
    }

    public function test_files_missing_required_columns_are_rejected(): void
    {
        $this->actingAs($this->admin)->post(route('admin.imports.preview'), [
            'mode' => 'create_only',
            'file' => $this->csv([['X-1', 'Name']], ['sku', 'name']),
        ])->assertSessionHasErrors(['file' => 'Missing required columns: category, product_type, price. Download the template for the expected layout.']);
    }

    public function test_non_csv_uploads_are_rejected(): void
    {
        $this->actingAs($this->admin)->post(route('admin.imports.preview'), [
            'mode' => 'create_only',
            'file' => UploadedFile::fake()->create('products.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors(['file' => 'Upload a CSV file (.csv).']);
    }
}
