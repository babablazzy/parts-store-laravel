<?php

namespace Tests\Feature\Content;

use App\Models\BlogCategory;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesTestImages;
use Tests\TestCase;

class ContentManagementTest extends TestCase
{
    use CreatesTestImages, RefreshDatabase;

    private User $editor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
        $this->editor = User::factory()->admin()->create();
    }

    public function test_built_in_pages_show_template_text_until_edited_text_is_published(): void
    {
        $this->get(route('pages.shipping'))->assertOk()->assertDontSee('Lagos same-day courier rules');

        $this->actingAs($this->editor)->post(route('admin.content.pages.store'), [
            'title' => 'Shipping information', 'slug' => 'shipping', 'body' => "## Lagos same-day courier rules\n\nOrders before noon ship today.", 'status' => 'draft',
        ])->assertRedirect();
        $this->get(route('pages.shipping'))->assertDontSee('Lagos same-day courier rules');

        $page = Page::sole();
        $this->actingAs($this->editor)->put(route('admin.content.pages.update', $page), [
            'title' => 'Shipping information', 'slug' => 'renamed', 'body' => $page->body, 'status' => 'published', 'meta_description' => 'How we ship parts.',
        ]);

        $this->assertSame('shipping', $page->refresh()->slug, 'Built-in pages keep their address.');
        $this->get(route('pages.shipping'))->assertOk()->assertSee('Lagos same-day courier rules')->assertSee('How we ship parts.');
    }

    public function test_contact_keeps_its_contact_channels_and_shows_edited_intro(): void
    {
        config(['store.contact.phone' => '+234 800 000 0000']);
        Page::create(['slug' => 'contact', 'title' => 'Contact us', 'body' => 'We answer within one hour.', 'status' => 'published', 'published_at' => now()]);

        $this->get(route('pages.contact'))->assertSee('We answer within one hour.')->assertSee('+234 800 000 0000');
    }

    public function test_cms_content_cannot_inject_scripts(): void
    {
        Page::create([
            'slug' => 'about', 'title' => 'About', 'status' => 'published', 'published_at' => now(),
            'body' => "<script>alert('x')</script>\n\n[click](javascript:alert(1)) <img src=x onerror=alert(1)>",
        ]);

        $html = $this->get(route('pages.about'))->assertOk()->getContent();

        $this->assertStringNotContainsString("<script>alert('x')</script>", $html);
        $this->assertStringNotContainsString('href="javascript:', $html);
        $this->assertStringNotContainsString('<img src=x onerror', $html);
    }

    public function test_warranty_page_exists_only_once_published(): void
    {
        $this->get(route('pages.warranty'))->assertNotFound();

        Page::create(['slug' => 'warranty', 'title' => 'Warranty information', 'body' => 'Boards carry 30 days.', 'status' => 'published', 'published_at' => now()]);

        $this->get(route('pages.warranty'))->assertOk()->assertSee('Boards carry 30 days.');
        $this->get(route('home'))->assertSee(route('pages.warranty'), false);
    }

    public function test_articles_can_be_written_scheduled_tagged_and_linked_to_products(): void
    {
        $category = BlogCategory::create(['name' => 'Troubleshooting', 'slug' => 'troubleshooting']);
        $product = Product::factory()->create(['name' => 'LED Backlight Kit']);

        $this->actingAs($this->editor)->post(route('admin.content.posts.store'), [
            'title' => 'Common LED backlight problems',
            'body' => "## Symptoms\n\nSound but no picture usually means the backlight.",
            'status' => 'published',
            'published_at' => now()->addDay()->format('Y-m-d H:i'),
            'blog_category_id' => $category->id,
            'tags' => 'Backlight, LG, backlight',
            'product_ids' => [$product->id],
            'featured_image' => $this->pngUpload('backlight.png'),
            'featured_image_alt' => 'Backlight strips on a TV panel',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $post = Post::sole();
        $this->assertSame('common-led-backlight-problems', $post->slug);
        $this->assertTrue($post->isScheduled());
        $this->assertSame(2, $post->tags()->count(), 'Duplicate tags are merged.');
        $this->assertNotNull($post->featured_image_url);

        // Scheduled: hidden from shoppers, previewable by staff.
        auth()->logout();
        $this->get(route('blog.show', $post))->assertNotFound();
        $this->get(route('blog.index'))->assertDontSee('Common LED backlight problems');
        $this->actingAs($this->editor)->get(route('blog.show', $post))->assertOk()->assertSee('Scheduled for');
        auth()->logout();

        $this->travel(2)->days();

        $response = $this->get(route('blog.show', $post))->assertOk()
            ->assertSee('Sound but no picture usually means the backlight.')
            ->assertSee('LED Backlight Kit')
            ->assertSee('"@type":"Article"', false);
        $this->assertStringNotContainsString('noindex', $response->getContent());

        $this->get(route('blog.category', $category))->assertOk()->assertSee('Common LED backlight problems');
        $this->get(route('blog.tag', 'lg'))->assertOk()->assertSee('noindex, follow', false);
        $this->get(route('sitemap'))->assertSee(route('blog.show', $post), false);
    }

    public function test_markdown_preview_and_permissions(): void
    {
        $this->actingAs($this->editor)->postJson(route('admin.content.preview'), ['body' => '**Bold** <script>x</script>'])
            ->assertOk()
            ->assertJsonPath('html', "<p><strong>Bold</strong> &lt;script&gt;x&lt;/script&gt;</p>\n");

        $support = User::factory()->create();
        $this->actingAs($support)->get(route('admin.content.posts.index'))->assertForbidden();
        $this->actingAs($support)->get(route('admin.content.pages.index'))->assertForbidden();
    }
}
