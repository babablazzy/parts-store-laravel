<?php

namespace Tests\Feature\Storefront;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Guards against N+1 queries: listing pages must run the same number of
 * queries whether they show a handful of products or a full page.
 */
class PageQueryCountTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Brand $brand;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->category = Category::factory()->create(['slug' => 'boards']);
        $this->brand = Brand::factory()->featured()->create(['slug' => 'acme']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function listingPages(): array
    {
        return ['home' => ['/'], 'shop' => ['/shop'], 'category' => ['/category/boards'], 'brand' => ['/brand/acme']];
    }

    #[DataProvider('listingPages')]
    public function test_query_count_does_not_grow_with_the_number_of_products(string $path): void
    {
        $this->addProducts(2);
        $this->get($path)->assertOk();
        $fewProducts = $this->countQueries(fn () => $this->get($path)->assertOk());

        // Saving products clears cached navigation, so warm it again before measuring.
        $this->addProducts(10);
        $this->get($path)->assertOk();
        $manyProducts = $this->countQueries(fn () => $this->get($path)->assertOk());

        $this->assertSame($fewProducts, $manyProducts, "{$path} runs extra queries per product.");
    }

    private function addProducts(int $count): void
    {
        Product::factory()->count($count)->featured()->for($this->category)->for($this->brand)->create()
            ->each(fn (Product $product) => ProductImage::factory()->for($product)->create());
    }

    private function countQueries(callable $request): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $request();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
