<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\QueuedResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_the_admin_can_search_customers_and_see_their_orders(): void
    {
        $customer = User::factory()->create(['name' => 'Ngozi Okafor', 'email' => 'ngozi@example.test']);
        $other = User::factory()->create(['name' => 'Bayo Ade']);
        $order = Order::factory()->paid()->for($customer)->create(['grand_total' => '15000.00']);

        $this->actingAs($this->admin)->get(route('admin.customers.index', ['q' => 'ngozi']))
            ->assertOk()->assertSee('Ngozi Okafor')->assertSee('₦15,000.00')->assertDontSee('Bayo Ade')->assertDontSee(route('admin.customers.show', $this->admin), false);

        $this->actingAs($this->admin)->get(route('admin.customers.show', $customer))->assertOk()->assertSee($order->number);
        $this->actingAs($this->admin)->get(route('admin.customers.show', $this->admin))->assertNotFound();
    }

    public function test_deactivating_a_customer_blocks_their_access_and_is_audited(): void
    {
        $customer = User::factory()->create(['password' => 'Customer-pass-1']);

        $this->actingAs($this->admin)->post(route('admin.customers.status', $customer), ['active' => 0])->assertRedirect();
        $this->assertFalse($customer->fresh()->is_active);
        $this->assertTrue(AuditLog::query()->where('action', 'customer.deactivated')->exists());

        auth()->logout();
        $this->post(route('login'), ['email' => $customer->email, 'password' => 'Customer-pass-1'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->admin)->post(route('admin.customers.status', $customer), ['active' => 1]);
        $this->assertTrue($customer->fresh()->is_active);
    }

    public function test_the_admin_can_send_a_password_reset_link(): void
    {
        Notification::fake();
        $customer = User::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.customers.password-reset', $customer))->assertSessionHas('toast', 'Password reset link sent.');

        Notification::assertSentTo($customer, QueuedResetPassword::class);
    }

    public function test_customers_cannot_open_the_customer_list(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.customers.index'))->assertForbidden();
    }

    public function test_the_admin_sets_the_exchange_rate_and_checkout_options_in_settings(): void
    {
        $this->actingAs($this->admin)->put(route('admin.settings.update'), ['settings' => [
            'checkout__ngn_per_usd' => '1500',
            'checkout__tax_rate' => '7.5',
            'checkout__tax_label' => 'VAT',
            'checkout__reservation_minutes' => '30',
            'stock__low_threshold' => '3',
        ]])->assertSessionHasNoErrors();

        $this->assertSame('1500', config('store.checkout.exchange_rates.USD'));
        $this->assertSame('7.5', config('store.checkout.tax_rate'));
        $this->assertSame(30, config('store.checkout.reservation_minutes'));
        $this->assertSame(3, config('store.low_stock_threshold'));

        // The new rate is what international visitors now see.
        $product = Product::factory()->create(['price' => '15000.00']);
        $this->get(route('products.show', $product), ['CF-IPCountry' => 'GB'])->assertSee('$10.00');

        $this->actingAs($this->admin)->put(route('admin.settings.update'), ['settings' => ['checkout__ngn_per_usd' => '0']])->assertSessionHasErrors('checkout.ngn_per_usd');
    }
}
