<?php

namespace Tests\Feature\Admin;

use App\Enums\AdminRole;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SetupApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_admin_from_prompts(): void
    {
        $this->artisan('app:setup', ['--seed' => 'none'])
            ->expectsQuestion('Admin email', 'Owner@Example.test')
            ->expectsQuestion('Admin name', 'Femi Owner')
            ->expectsQuestion('Password', 'Strong-Admin-2026')
            ->expectsQuestion('Confirm password', 'Strong-Admin-2026')
            ->assertSuccessful();

        $admin = User::storeAdmin();
        $this->assertSame('owner@example.test', $admin->email);
        $this->assertSame('Femi', $admin->first_name);
        $this->assertSame(AdminRole::SuperAdmin, $admin->role);
        $this->assertTrue(Hash::check('Strong-Admin-2026', $admin->password));
        $this->assertNotNull($admin->email_verified_at);
    }

    public function test_it_updates_the_admin_password_and_hands_over_the_role(): void
    {
        $old = User::factory()->admin()->create(['email' => 'old@example.test']);

        $this->artisan('app:setup', ['--seed' => 'none'])
            ->expectsQuestion('Admin email', 'new@example.test')
            ->expectsQuestion('Admin name', 'New Owner')
            ->expectsQuestion('Password', 'Another-Admin-2026')
            ->expectsQuestion('Confirm password', 'Another-Admin-2026')
            ->expectsConfirmation('Make new@example.test the admin? old@example.test becomes a regular customer.', 'yes')
            ->assertSuccessful();

        $this->assertNull($old->fresh()->role);
        $this->assertSame('new@example.test', User::storeAdmin()->email);
    }

    public function test_weak_or_mismatched_passwords_are_refused(): void
    {
        $this->artisan('app:setup', ['--seed' => 'none'])
            ->expectsQuestion('Admin email', 'owner@example.test')
            ->expectsQuestion('Admin name', 'Owner')
            ->expectsQuestion('Password', 'short')
            ->expectsQuestion('Confirm password', 'short')
            ->assertFailed();

        $this->artisan('app:setup', ['--seed' => 'none'])
            ->expectsQuestion('Admin email', 'owner@example.test')
            ->expectsQuestion('Admin name', 'Owner')
            ->expectsQuestion('Password', 'Strong-Admin-2026')
            ->expectsQuestion('Confirm password', 'Different-Admin-2026')
            ->assertFailed();

        $this->assertNull(User::storeAdmin());
    }

    public function test_essentials_seed_loads_shipping_zones_without_demo_accounts(): void
    {
        $this->artisan('app:setup', ['--seed' => 'essentials', '--skip-admin' => true, '--no-interaction' => true])->assertSuccessful();

        $this->assertTrue(ShippingZone::query()->exists());
        $this->assertFalse(User::query()->where('email', 'test@example.com')->exists());
    }

    public function test_production_refuses_to_wipe_without_force_or_to_load_demo_data(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('app:setup', ['--fresh' => true, '--no-interaction' => true])->assertFailed();
        $this->artisan('app:setup', ['--seed' => 'demo', '--skip-admin' => true, '--no-interaction' => true])->assertFailed();
    }

    public function test_the_public_setup_file_hands_requests_to_laravel(): void
    {
        $source = file_get_contents(public_path('setup.php'));

        $this->assertStringContainsString("require __DIR__.'/index.php';", $source);
        $this->assertStringNotContainsString('Artisan', $source);
    }
}
