<?php

namespace Tests\Feature\Admin;

use App\Enums\AdminRole;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Cache\RateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WebSetupTest extends TestCase
{
    use RefreshDatabase;

    private const string TOKEN = 'test-setup-token-0123456789abcdef0123';

    protected function setUp(): void
    {
        parent::setUp();

        config(['store.setup.token' => self::TOKEN]);
        @unlink(storage_path('app/private/setup.lock'));
        (new RateLimiter(Cache::store('file')))->clear('web-setup:127.0.0.1');
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('app/private/setup.lock'));

        parent::tearDown();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return [
            'token' => self::TOKEN,
            'seed' => 'none',
            'admin_email' => 'owner@example.test',
            'admin_name' => 'Femi Owner',
            'admin_password' => 'Strong-Admin-2026',
            'admin_password_confirmation' => 'Strong-Admin-2026',
            ...$overrides,
        ];
    }

    public function test_the_page_does_not_exist_without_a_long_token(): void
    {
        config(['store.setup.token' => null]);
        $this->get('/setup.php')->assertNotFound()->assertDontSee('Store setup');
        $this->post('/setup.php', $this->form())->assertNotFound();

        config(['store.setup.token' => 'too-short']);
        $this->get('/setup.php')->assertNotFound();
    }

    public function test_the_page_shows_the_server_and_is_never_cached_or_indexed(): void
    {
        $this->get('/setup.php')->assertOk()
            ->assertSee('Store setup')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertDontSee(self::TOKEN);
    }

    public function test_a_correct_run_sets_the_admin_loads_data_and_then_locks_the_page(): void
    {
        $this->post('/setup.php', $this->form(['seed' => 'essentials']))
            ->assertOk()->assertSee('Setup complete')->assertSee('owner@example.test is the admin');

        $admin = User::storeAdmin();
        $this->assertSame(AdminRole::SuperAdmin, $admin->role);
        $this->assertTrue(Hash::check('Strong-Admin-2026', $admin->password));
        $this->assertTrue(ShippingZone::query()->exists());

        $this->get('/setup.php')->assertNotFound();
        $this->post('/setup.php', $this->form())->assertNotFound();

        // A new token re-opens the page.
        config(['store.setup.token' => self::TOKEN.'-rotated']);
        $this->get('/setup.php')->assertOk();
    }

    public function test_wrong_tokens_are_refused_and_rate_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post('/setup.php', $this->form(['token' => 'wrong-token']))->assertForbidden()->assertSee('The setup token is wrong.');
        }

        $this->post('/setup.php', $this->form())->assertTooManyRequests();
        $this->assertNull(User::storeAdmin());
    }

    public function test_a_wipe_needs_the_database_name_typed_exactly(): void
    {
        $customer = User::factory()->create();

        $this->post('/setup.php', $this->form(['fresh' => '1', 'confirm_database' => 'not-the-database']))
            ->assertUnprocessable()->assertSee('does not match');

        $this->assertModelExists($customer);
    }

    public function test_weak_or_mismatched_passwords_change_nothing(): void
    {
        $this->post('/setup.php', $this->form(['admin_password' => 'short', 'admin_password_confirmation' => 'short']))->assertUnprocessable();
        $this->post('/setup.php', $this->form(['admin_password_confirmation' => 'Different-Admin-2026']))->assertUnprocessable()->assertSee('The two passwords do not match.');

        $this->assertNull(User::storeAdmin());
        $this->get('/setup.php')->assertOk();
    }

    public function test_an_existing_admin_can_keep_their_password(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'owner@example.test', 'password' => 'Original-Admin-2026']);

        $this->post('/setup.php', $this->form(['admin_name' => 'Renamed Owner', 'admin_password' => '', 'admin_password_confirmation' => '']))->assertOk()->assertSee('Setup complete');

        $this->assertSame('Renamed Owner', $admin->fresh()->name);
        $this->assertTrue(Hash::check('Original-Admin-2026', $admin->fresh()->password));
    }

    public function test_production_refuses_the_demo_catalogue(): void
    {
        $this->app['env'] = 'production';

        $this->post('/setup.php', $this->form(['seed' => 'demo']))->assertUnprocessable()->assertSee('not loaded in production');
        $this->assertNull(User::storeAdmin());
    }
}
