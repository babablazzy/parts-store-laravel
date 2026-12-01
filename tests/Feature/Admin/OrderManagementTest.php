<?php

namespace Tests\Feature\Admin;

use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\AuditLog;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use App\Notifications\OrderUpdate;
use App\Services\Inventory\InventoryReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Notification::fake();
        config(['services.flutterwave.secret_key' => 'FLWSECK_TEST-secret', 'services.flutterwave.base_url' => 'https://api.flutterwave.test/v3']);
        $this->admin = User::factory()->admin()->create();
    }

    /**
     * A paid order for 2 units whose stock has been deducted.
     */
    private function paidOrder(Product $product): Order
    {
        $order = Order::factory()->create(['grand_total' => '20000.00']);
        $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'sku' => $product->sku, 'unit_price' => '10000.00', 'quantity' => 2, 'line_total' => '20000.00']);
        app(InventoryReservationService::class)->reserve($order);
        app(InventoryReservationService::class)->deduct($order);
        $order->forceFill(['status' => OrderStatus::Confirmed, 'payment_status' => PaymentStatus::Successful, 'paid_at' => now()])->save();
        $order->payments()->create(['gateway' => 'flutterwave', 'reference' => $order->number.'-PAY', 'gateway_transaction_id' => '4455', 'amount' => '20000.00', 'currency' => 'NGN', 'status' => PaymentStatus::Successful, 'paid_at' => now()]);

        return $order;
    }

    public function test_staff_can_search_and_filter_orders(): void
    {
        $match = Order::factory()->create(['email' => 'findme@example.com']);
        $other = Order::factory()->paid()->create();

        $this->actingAs($this->admin)->get(route('admin.orders.index', ['q' => 'findme']))->assertOk()->assertSee($match->number)->assertDontSee($other->number);
        $this->actingAs($this->admin)->get(route('admin.orders.index', ['status' => 'confirmed']))->assertSee($other->number)->assertDontSee($match->number);
        $this->actingAs($this->admin)->get(route('admin.orders.show', $match))->assertOk()->assertSee($match->customer_name);
    }

    public function test_status_changes_follow_allowed_transitions_and_are_recorded(): void
    {
        $order = $this->paidOrder(Product::factory()->create(['stock_quantity' => 5]));

        $this->actingAs($this->admin)->post(route('admin.orders.status', $order), ['status' => 'shipped'])->assertSessionHasErrors('status');
        $this->actingAs($this->admin)->post(route('admin.orders.status', $order), ['status' => 'processing', 'note' => 'Picking now'])->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::Processing, $order->refresh()->status);
        $this->assertSame('Picking now', $order->statusHistory()->first()->note);
        $this->assertTrue(AuditLog::query()->where('action', 'order.status_changed')->exists());
        Notification::assertSentOnDemand(OrderUpdate::class);
    }

    public function test_unpaid_orders_cannot_be_confirmed_by_hand(): void
    {
        $order = Order::factory()->create();

        $this->actingAs($this->admin)->post(route('admin.orders.status', $order), ['status' => 'confirmed'])->assertSessionHasErrors('status');
        $this->assertSame(OrderStatus::PendingPayment, $order->refresh()->status);
    }

    public function test_cancelling_a_paid_order_returns_stock(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $order = $this->paidOrder($product);
        $this->assertSame(3, $product->refresh()->stock_quantity);

        $this->actingAs($this->admin)->post(route('admin.orders.status', $order), ['status' => 'cancelled']);

        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
        $this->assertSame(5, $product->refresh()->stock_quantity);
        $this->assertTrue($product->inventoryMovements()->where('type', InventoryMovementType::CustomerReturn)->exists());
    }

    public function test_refunds_go_through_the_gateway_and_cannot_exceed_the_payment(): void
    {
        Http::fake(['*/transactions/4455/refund' => Http::response(['status' => 'success', 'data' => ['id' => 77, 'status' => 'completed']])]);
        $order = $this->paidOrder(Product::factory()->create(['stock_quantity' => 5]));

        $this->actingAs($this->admin)->post(route('admin.orders.refunds.store', $order), ['amount' => '25000', 'method' => 'gateway', 'reason' => 'Too much', 'confirm' => '1'])->assertSessionHasErrors('amount');

        $this->actingAs($this->admin)->post(route('admin.orders.refunds.store', $order), ['amount' => '5000', 'method' => 'gateway', 'reason' => 'Damaged part', 'confirm' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(PaymentStatus::PartiallyRefunded, $order->refresh()->payment_status);
        $this->assertSame('5000.00', $order->refunded_total);
        Http::assertSent(fn ($request) => $request['amount'] === '5000.00');

        $this->actingAs($this->admin)->post(route('admin.orders.refunds.store', $order), ['amount' => '15000', 'method' => 'manual', 'reason' => 'Rest paid by transfer', 'confirm' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(PaymentStatus::Refunded, $order->refresh()->payment_status);
        $this->assertSame(2, Payment::sole()->refunds()->count());
        Notification::assertSentOnDemand(OrderUpdate::class, fn (OrderUpdate $notification) => $notification->event === 'refunded');
    }

    public function test_internal_notes_are_hidden_from_customers(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->paid()->for($customer)->create();

        $this->actingAs($this->admin)->post(route('admin.orders.notes.store', $order), ['body' => 'Customer is rude', 'is_customer_visible' => '0']);
        $this->actingAs($this->admin)->post(route('admin.orders.notes.store', $order), ['body' => 'Your part has been tested', 'is_customer_visible' => '1']);

        $this->actingAs($customer)->get(route('account.orders.show', $order))->assertSee('Your part has been tested')->assertDontSee('Customer is rude');
    }

    public function test_customers_cannot_refund_or_change_orders(): void
    {
        $order = $this->paidOrder(Product::factory()->create(['stock_quantity' => 5]));

        $this->actingAs(User::factory()->create())
            ->post(route('admin.orders.refunds.store', $order), ['amount' => '100', 'method' => 'manual', 'reason' => 'x', 'confirm' => '1'])->assertForbidden();
        $this->actingAs(User::factory()->create())
            ->post(route('admin.orders.status', $order), ['status' => 'processing'])->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('admin.orders.index'))->assertForbidden();
    }

    public function test_shipping_zones_and_methods_can_be_managed(): void
    {
        $this->actingAs($this->admin)->post(route('admin.shipping.zones.store'), ['name' => 'West Africa', 'destinations' => "GH\nNG:Lagos\n*", 'is_active' => '1'])->assertRedirect();
        $zone = ShippingZone::sole();
        $this->assertSame(3, $zone->rules()->count());

        $this->actingAs($this->admin)->post(route('admin.shipping.zones.store'), ['name' => 'Bad', 'destinations' => 'ZZ'])->assertSessionHasErrors('destinations');

        $this->actingAs($this->admin)->post(route('admin.shipping.methods.store', $zone), ['name' => 'Express', 'type' => 'flat_rate', 'base_rate' => '5000', 'per_kg_rate' => '100', 'is_active' => '1'])->assertRedirect();
        $this->assertSame('express', $zone->methods()->sole()->code);

        $this->actingAs($this->admin)->get(route('admin.shipping.index'))->assertOk()->assertSee('West Africa')->assertSee('Express');
    }

    public function test_coupons_can_be_created_and_used_coupons_are_switched_off_not_deleted(): void
    {
        $this->actingAs($this->admin)->post(route('admin.coupons.store'), ['code' => 'save10', 'type' => 'percentage', 'value' => '150', 'applies_to' => 'all'])->assertSessionHasErrors('value');
        $this->actingAs($this->admin)->post(route('admin.coupons.store'), ['code' => 'save10', 'type' => 'percentage', 'value' => '10', 'applies_to' => 'all', 'is_active' => '1'])->assertRedirect();

        $coupon = Coupon::sole();
        $this->assertSame('SAVE10', $coupon->code);

        $coupon->redemptions()->create(['order_id' => Order::factory()->create()->id, 'email' => 'a@example.com', 'discount_amount' => '10']);
        $this->actingAs($this->admin)->delete(route('admin.coupons.destroy', $coupon));

        $this->assertFalse($coupon->refresh()->is_active);
    }
}
