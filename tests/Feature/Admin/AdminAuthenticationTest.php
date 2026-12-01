<?php

namespace Tests\Feature\Admin;

use App\Enums\AdminRole;
use App\Enums\Permission;
use App\Models\AuditLog;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_the_old_admin_login_address_forwards_to_the_single_login_page(): void
    {
        $this->get('/admin/login')->assertRedirect(route('login', ['return' => '/admin']))->assertStatus(301);
    }

    public function test_the_admin_signs_in_on_the_main_login_page_and_lands_in_the_admin(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'Correct-horse-1']);

        $this->post(route('login'), ['email' => $admin->email, 'password' => 'Correct-horse-1'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertNotNull($admin->fresh()->last_login_at);
        $this->assertDatabaseHas(AuditLog::class, ['user_id' => $admin->id, 'action' => 'auth.login']);
    }

    public function test_customers_land_in_their_account_from_the_same_page(): void
    {
        $customer = User::factory()->create(['password' => 'Customer-pass-1']);

        $this->post(route('login'), ['email' => $customer->email, 'password' => 'Customer-pass-1'])
            ->assertRedirect(route('account.dashboard'));
    }

    public function test_the_admin_returns_to_the_admin_page_they_tried_to_open(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'Correct-horse-1']);

        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $admin->email, 'password' => 'Correct-horse-1'])
            ->assertRedirect(route('admin.orders.index'));
    }

    public function test_customers_are_never_sent_on_to_an_admin_page(): void
    {
        $customer = User::factory()->create(['password' => 'Customer-pass-1']);

        $this->get(route('admin.orders.index'));
        $this->post(route('login'), ['email' => $customer->email, 'password' => 'Customer-pass-1'])
            ->assertRedirect(route('account.dashboard'));
    }

    public function test_a_deactivated_admin_cannot_sign_in(): void
    {
        $admin = User::factory()->admin()->inactive()->create(['password' => 'Correct-horse-1']);

        $this->post(route('login'), ['email' => $admin->email, 'password' => 'Correct-horse-1'])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_the_admin_can_sign_out(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.products.index'))->assertRedirect(route('login'));
    }

    public function test_customers_cannot_open_admin_pages_or_call_admin_endpoints(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.products.store'), ['name' => 'Injected'])->assertForbidden();
        $this->assertDatabaseMissing('products', ['name' => 'Injected']);
    }

    public function test_there_can_only_be_one_admin(): void
    {
        User::factory()->admin()->create();

        $this->expectException(DomainException::class);

        User::factory()->create()->forceFill(['role' => AdminRole::SuperAdmin])->save();
    }

    public function test_admin_create_refuses_a_second_admin_and_can_transfer_the_role(): void
    {
        $current = User::factory()->admin()->create(['email' => 'owner@example.test']);
        $next = User::factory()->create(['email' => 'new-owner@example.test']);

        $this->artisan('admin:create', ['email' => 'new-owner@example.test'])->expectsOutputToContain('There can only be one')->assertFailed();
        $this->assertFalse($next->fresh()->isAdmin());

        $this->artisan('admin:create', ['email' => 'new-owner@example.test', '--transfer' => true])->assertSuccessful();

        $this->assertTrue($next->fresh()->isAdmin());
        $this->assertFalse($current->fresh()->isAdmin());
        $this->assertSame(1, User::query()->whereNotNull('role')->count());
    }

    public function test_the_admin_has_every_permission(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (Permission::cases() as $permission) {
            $this->assertTrue($admin->can($permission->value), $permission->value);
        }
    }

    public function test_dashboard_shows_catalogue_statistics(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Total products')
            ->assertSee('Inventory value (cost)');
    }
}
