<?php

namespace Tests\Feature\Storefront;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_homepage_shows_featured_products_and_brands_without_drafts(): void
    {
        $brand = Brand::factory()->featured()->create(['name' => 'Acme Panels']);
        $product = Product::factory()->featured()->for($brand)->create(['name' => 'Acme 55in Power Board']);
        $draft = Product::factory()->featured()->draft()->create(['name' => 'Hidden Draft Board']);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee($product->name)
            ->assertSee('Acme Panels')
            ->assertDontSee($draft->name)
            ->assertDontSee('Sample Customer')
            ->assertSee('<link rel="canonical" href="'.route('home').'">', false);
    }

    public function test_header_lists_active_categories_only(): void
    {
        Category::factory()->create(['name' => 'Visible Category']);
        Category::factory()->inactive()->create(['name' => 'Hidden Category']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Visible Category')
            ->assertDontSee('Hidden Category');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function informationPages(): array
    {
        return [
            'about' => ['pages.about', 'About us'],
            'contact' => ['pages.contact', 'Contact us'],
            'faq' => ['pages.faq', 'Frequently asked questions'],
            'shipping' => ['pages.shipping', 'Shipping information'],
            'returns' => ['pages.returns', 'Return policy'],
            'privacy' => ['pages.privacy', 'Privacy policy'],
            'terms' => ['pages.terms', 'Terms and conditions'],
        ];
    }

    #[DataProvider('informationPages')]
    public function test_information_page_renders_with_its_own_title(string $routeName, string $heading): void
    {
        $this->get(route($routeName))
            ->assertOk()
            ->assertSee("<title>{$heading} | ".config('store.name').'</title>', false)
            ->assertSee('<link rel="canonical" href="'.route($routeName).'">', false);
    }

    public function test_contact_page_hides_unconfigured_contact_details(): void
    {
        config(['store.contact' => ['email' => null, 'phone' => null, 'whatsapp' => null, 'address' => null, 'business_hours' => null]]);

        $this->get(route('pages.contact'))
            ->assertOk()
            ->assertSee('details will be published here shortly')
            ->assertDontSee('tel:', false)
            ->assertDontSee('mailto:', false);
    }

    public function test_contact_page_shows_configured_contact_details(): void
    {
        config(['store.contact.phone' => '+234 800 000 0000', 'store.contact.email' => 'sales@store.test']);

        $this->get(route('pages.contact'))
            ->assertOk()
            ->assertSee('+234 800 000 0000')
            ->assertSee('mailto:sales@store.test', false);
    }

    public function test_sitemap_lists_published_catalogue_urls_only(): void
    {
        $category = Category::factory()->create();
        $brand = Brand::factory()->create();
        $published = Product::factory()->for($category)->for($brand)->create();
        $draft = Product::factory()->draft()->create();
        $inactiveCategory = Category::factory()->inactive()->create();

        $response = $this->get(route('sitemap'));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('products.show', $published), false)
            ->assertSee(route('categories.show', $category), false)
            ->assertSee(route('brands.show', $brand), false)
            ->assertSee(route('pages.about'), false)
            ->assertDontSee(route('products.show', $draft), false)
            ->assertDontSee(route('categories.show', $inactiveCategory), false);
    }

    public function test_robots_blocks_crawlers_outside_production(): void
    {
        $this->get(route('robots'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /')
            ->assertDontSee('Sitemap:');
    }

    public function test_robots_points_to_sitemap_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->get(route('robots'))
            ->assertOk()
            ->assertSee('Sitemap: '.route('sitemap'))
            ->assertSee('Disallow: /admin');
    }
}
