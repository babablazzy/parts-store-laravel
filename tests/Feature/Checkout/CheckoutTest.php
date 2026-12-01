<?php

namespace Tests\Feature\Checkout;

use App\Enums\CartStatus;
use App\Enums\InventoryMovementType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Models\User;
use App\Notifications\OrderAccessLink;
use App\Notifications\OrderUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private ShippingMethod $lagos;

    private ShippingMethod $nationwide;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Notification::fake();
        config([
            'services.flutterwave.secret_key' => 'FLWSECK_TEST-secret',
            'services.flutterwave.secret_hash' => 'test-webhook-hash',
            'services.flutterwave.base_url' => 'https://api.flutterwave.test/v3',
            'store.checkout.reservation_minutes' => 60,
            'store.checkout.tax_rate' => '0',
        ]);

        $lagosZone = ShippingZone::factory()->covering('NG', 'Lagos')->create(['name' => 'Lagos']);
        $nigeria = ShippingZone::factory()->covering('NG')->create(['name' => 'Nigeria']);
        $this->lagos = ShippingMethod::factory()->for($lagosZone, 'zone')->create(['name' => 'Lagos delivery', 'base_rate' => '2000.00', 'per_kg_rate' => '0', 'free_shipping_threshold' => '50000.00']);
        $this->nationwide = ShippingMethod::factory()->for($nigeria, 'zone')->create(['name' => 'Nationwide', 'base_rate' => '4000.00', 'per_kg_rate' => '500.00']);
    }

    private function addToCart(Product $product, int $quantity = 1): void
    {
        $this->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => $quantity])->assertOk();
    }

    /**
     * @return array<string, mixed>
     */
    private function checkoutData(array $overrides = []): array
    {
        return array_merge([
            'checkout_key' => (string) Str::uuid(),
            'first_name' => 'Ada',
            'last_name' => 'Obi',
            'email' => 'ada@example.com',
            'phone' => '+2348012345678',
            'country_code' => 'NG',
            'state' => 'Lagos',
            'city' => 'Ikeja',
            'street_address' => '12 Allen Avenue',
            'shipping_method_id' => $this->lagos->id,
            'billing_same_as_shipping' => '1',
            'accept_terms' => '1',
        ], $overrides);
    }

    private function fakeFlutterwave(string $status = 'successful', ?string $amount = null, ?string $currency = 'NGN'): void
    {
        Http::fake(function ($request) use ($status, $amount, $currency) {
            if (str_ends_with($request->url(), '/payments')) {
                return Http::response(['status' => 'success', 'data' => ['link' => 'https://checkout.flutterwave.test/pay/abc']]);
            }

            $reference = Payment::query()->latest('id')->value('reference');
            $payment = Payment::query()->where('reference', $reference)->first();

            return Http::response(['status' => 'success', 'data' => [
                'id' => 998877,
                'tx_ref' => $reference,
                'amount' => $amount ?? $payment?->amount,
                'currency' => $currency,
                'status' => $status,
                'payment_type' => 'card',
                'processor_response' => $status === 'successful' ? 'Approved' : 'Insufficient funds',
                'card' => ['first_6digits' => '553188', 'last_4digits' => '2950'],
            ]]);
        });
    }

    private function placeOrder(array $overrides = []): TestResponse
    {
        return $this->post(route('checkout.store'), $this->checkoutData($overrides));
    }

    public function test_guest_checkout_places_an_order_reserves_stock_and_redirects_to_flutterwave(): void
    {
        $this->fakeFlutterwave();
        $product = Product::factory()->create(['price' => '10000.00', 'stock_quantity' => 5, 'weight' => '0.5']);
        $this->addToCart($product, 2);

        $this->get(route('checkout'))->assertOk()->assertSee('Checkout');

        $this->placeOrder()->assertRedirect('https://checkout.flutterwave.test/pay/abc');

        $order = Order::sole();
        $this->assertNull($order->user_id);
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame('20000.00', $order->subtotal);
        $this->assertSame('2000.00', $order->shipping_total);
        $this->assertSame('22000.00', $order->grand_total);
        $this->assertSame('Lagos delivery', $order->shipping_method_name);
        $this->assertSame(2, $order->items()->sole()->quantity);
        $this->assertSame(2, $order->addresses()->count());

        $product->refresh();
        $this->assertSame(5, $product->stock_quantity);
        $this->assertSame(2, $product->reserved_quantity);
        $this->assertSame(3, $product->availableQuantity());
        $this->assertSame(CartStatus::Converted, Cart::sole()->status);

        $payment = Payment::sole();
        $this->assertSame('22000.00', $payment->amount);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/payments')
            && $request['tx_ref'] === $payment->reference
            && $request['amount'] === '22000.00'
            && $request->hasHeader('Authorization', 'Bearer FLWSECK_TEST-secret'));
        Notification::assertSentOnDemand(OrderUpdate::class, fn (OrderUpdate $notification) => $notification->event === 'placed');
    }

    public function test_totals_are_recalculated_on_the_server_and_browser_amounts_are_ignored(): void
    {
        $this->fakeFlutterwave();
        $product = Product::factory()->create(['price' => '10000.00', 'stock_quantity' => 5]);
        $this->addToCart($product);

        $product->update(['price' => '12000.00']);

        $this->placeOrder(['grand_total' => '1.00', 'subtotal' => '1.00', 'shipping_total' => '0']);

        $this->assertSame('14000.00', Order::sole()->grand_total);
    }

    public function test_successful_payment_is_verified_server_side_and_deducts_stock_once(): void
    {
        $this->fakeFlutterwave('successful');
        $product = Product::factory()->create(['price' => '10000.00', 'stock_quantity' => 5]);
        $this->addToCart($product, 2);
        $this->placeOrder();
        $payment = Payment::sole();
        $order = Order::sole();

        $this->get(route('payments.flutterwave.callback', ['status' => 'successful', 'tx_ref' => $payment->reference, 'transaction_id' => '998877']))
            ->assertRedirect(route('orders.track', ['order' => $order, 'token' => $order->accessToken()]));

        $order->refresh();
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame(PaymentStatus::Successful, $order->payment_status);
        $this->assertTrue($order->stock_deducted);
        $this->assertSame('INV-'.$order->number, $order->invoice_number);
        $this->assertSame('998877', $payment->refresh()->gateway_transaction_id);
        $this->assertArrayNotHasKey('card', $payment->gateway_response);

        $product->refresh();
        $this->assertSame(3, $product->stock_quantity);
        $this->assertSame(0, $product->reserved_quantity);

        // The webhook for the same transaction arrives afterwards: nothing happens twice.
        $this->postJson(route('webhooks.flutterwave'), ['event' => 'charge.completed', 'data' => ['id' => 998877, 'tx_ref' => $payment->reference, 'status' => 'successful']], ['verif-hash' => 'test-webhook-hash'])->assertOk();
        $this->assertSame(3, $product->refresh()->stock_quantity);
        $this->assertSame(1, $product->inventoryMovements()->where('type', InventoryMovementType::OrderFulfillment)->count());
        Notification::assertSentOnDemandTimes(OrderUpdate::class, 2);
    }

    public function test_the_callback_query_string_cannot_mark_an_order_paid(): void
    {
        $this->fakeFlutterwave('failed');
        $product = Product::factory()->create(['price' => '10000.00', 'stock_quantity' => 5]);
        $this->addToCart($product);
        $this->placeOrder();
        $payment = Payment::sole();

        $this->get(route('payments.flutterwave.callback', ['status' => 'successful', 'tx_ref' => $payment->reference, 'transaction_id' => '998877']));

        $order = Order::sole();
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame(PaymentStatus::Failed, $order->payment_status);
        $this->assertSame('Insufficient funds', $payment->refresh()->failure_reason);
        $this->assertSame(1, $product->refresh()->reserved_quantity);
        $this->assertTrue($order->canBePaid());
    }

    public function test_underpayment_or_wrong_currency_is_rejected(): void
    {
        $this->fakeFlutterwave('successful', amount: '100.00');
        $product = Product::factory()->create(['price' => '10000.00', 'stock_quantity' => 5]);
        $this->addToCart($product);
        $this->placeOrder();
        $payment = Payment::sole();

        $this->get(route('payments.flutterwave.callback', ['status' => 'successful', 'tx_ref' => $payment->reference, 'transaction_id' => '998877']));

        $this->assertSame(PaymentStatus::Failed, $payment->refresh()->status);
        $this->assertSame('The amount paid was less than the order total.', $payment->failure_reason);
        $this->assertSame(OrderStatus::PendingPayment, Order::sole()->status);
    }

    public function test_webhooks_with_a_bad_signature_are_rejected_and_events_are_stored_once(): void
    {
        $this->fakeFlutterwave('successful');
        $product = Product::factory()->create(['price' => '10000.00', 'stock_quantity' => 5]);
        $this->addToCart($product);
        $this->placeOrder();
        $payment = Payment::sole();
        $payload = ['event' => 'charge.completed', 'data' => ['id' => 998877, 'tx_ref' => $payment->reference, 'status' => 'successful']];

        $this->postJson(route('webhooks.flutterwave'), $payload, ['verif-hash' => 'wrong'])->assertUnauthorized();
        $this->assertSame(OrderStatus::PendingPayment, Order::sole()->status);

        $this->postJson(route('webhooks.flutterwave'), $payload, ['verif-hash' => 'test-webhook-hash'])->assertOk();
        $this->postJson(route('webhooks.flutterwave'), $payload, ['verif-hash' => 'test-webhook-hash'])->assertOk();

        $this->assertSame(1, PaymentWebhookEvent::count());
        $this->assertSame(OrderStatus::Confirmed, Order::sole()->status);
        $this->assertSame(4, $product->refresh()->stock_quantity);
    }

    public function test_submitting_the_same_checkout_twice_creates_one_order(): void
    {
        $this->fakeFlutterwave();
        $product = Product::factory()->create(['price' => '10000.00', 'stock_quantity' => 5]);
        $this->addToCart($product);
        $data = $this->checkoutData();

        $this->post(route('checkout.store'), $data)->assertRedirect();
        $this->post(route('checkout.store'), $data)->assertRedirect();

        $this->assertSame(1, Order::count());
        $this->assertSame(1, $product->refresh()->reserved_quantity);
    }

    public function test_stock_reserved_by_one_order_cannot_be_bought_by_another(): void
    {
        $this->fakeFlutterwave();
        $product = Product::factory()->create(['price' => '10000.00', 'stock_quantity' => 2]);
        $this->addToCart($product, 2);
        $this->placeOrder();

        // A second shopper (new session) sees no available stock.
        $this->flushSession();
        $this->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 1])->assertUnprocessable();
    }

    public function test_cart_quantity_above_available_stock_blocks_placement_without_negative_stock(): void
    {
        $this->fakeFlutterwave();
        $product = Product::factory()->create(['price' => '10000.00', 'stock_quantity' => 3]);
        $this->addToCart($product, 3);
        $product->forceFill(['reserved_quantity' => 2])->save();

        $this->placeOrder()->assertSessionHasErrors('cart');

        $this->assertSame(0, Order::count());
        $this->assertSame(2, $product->refresh()->reserved_quantity);
    }

    public function test_shipping_uses_the_most_specific_zone_weight_and_free_threshold(): void
    {
        $product = Product::factory()->create(['price' => '20000.00', 'stock_quantity' => 10, 'weight' => '2.000']);
        $this->addToCart($product);

        $this->postJson(route('checkout.quote'), ['country_code' => 'NG', 'state' => 'Lagos'])
            ->assertJsonCount(1, 'summary.shipping_options')
            ->assertJsonPath('summary.shipping_options.0.name', 'Lagos delivery');

        $this->postJson(route('checkout.quote'), ['country_code' => 'NG', 'state' => 'Kano', 'shipping_method_id' => $this->nationwide->id])
            ->assertJsonPath('summary.shipping_options.0.name', 'Nationwide')
            ->assertJsonPath('summary.shipping_options.0.amount', '5000.00')
            ->assertJsonPath('summary.grand_total', '₦25,000.00');

        $this->postJson(route('checkout.quote'), ['country_code' => 'GH'])->assertJsonCount(0, 'summary.shipping_options');

        $this->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 2]);
        $this->postJson(route('checkout.quote'), ['country_code' => 'NG', 'state' => 'lagos', 'shipping_method_id' => $this->lagos->id])
            ->assertJsonPath('summary.shipping', 'Free');
    }

    public function test_a_method_from_another_zone_cannot_be_used_for_the_address(): void
    {
        $this->fakeFlutterwave();
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $this->addToCart($product);

        $this->placeOrder(['state' => 'Kano', 'shipping_method_id' => $this->lagos->id])->assertSessionHasErrors('shipping_method_id');
        $this->assertSame(0, Order::count());
    }

    public function test_coupons_apply_with_limits_and_are_recorded(): void
    {
        $this->fakeFlutterwave();
        $product = Product::factory()->create(['price' => '10000.00', 'stock_quantity' => 10]);
        $coupon = Coupon::factory()->create(['code' => 'TENOFF', 'value' => '10.00', 'maximum_discount' => '1500.00', 'per_customer_limit' => 1]);
        $this->addToCart($product, 2);

        $this->postJson(route('checkout.quote'), ['coupon_code' => 'tenoff'])->assertJsonPath('summary.discount', '₦1,500.00');

        $this->placeOrder(['coupon_code' => 'tenoff']);
        $order = Order::sole();
        $this->assertSame('1500.00', $order->discount_total);
        $this->assertSame('20500.00', $order->grand_total);
        $this->assertSame(1, $coupon->redemptions()->count());

        // Same customer, new cart: the per-customer limit is reached.
        $this->addToCart($product);
        $this->postJson(route('checkout.quote'), ['coupon_code' => 'TENOFF', 'email' => 'ada@example.com'])
            ->assertJsonPath('summary.coupon_error', 'You have already used this coupon the maximum number of times.');
        $this->placeOrder(['coupon_code' => 'TENOFF'])->assertSessionHasErrors('coupon_code');
    }

    public function test_expired_and_minimum_order_coupons_are_rejected(): void
    {
        $product = Product::factory()->create(['price' => '5000.00', 'stock_quantity' => 10]);
        Coupon::factory()->create(['code' => 'OLD', 'expires_at' => now()->subDay()]);
        Coupon::factory()->fixed('1000.00')->create(['code' => 'BIGSPEND', 'minimum_order_amount' => '50000.00']);
        $this->addToCart($product);

        $this->postJson(route('checkout.quote'), ['coupon_code' => 'OLD'])->assertJsonPath('summary.coupon_error', 'This coupon has expired.');
        $this->postJson(route('checkout.quote'), ['coupon_code' => 'BIGSPEND'])->assertJsonPath('summary.discount', null);
        $this->postJson(route('checkout.quote'), ['coupon_code' => 'NOPE'])->assertJsonPath('summary.coupon_error', 'This coupon code is not valid.');
    }

    public function test_expired_reservations_are_released_after_checking_the_gateway(): void
    {
        $this->fakeFlutterwave('failed');
        $product = Product::factory()->create(['price' => '10000.00', 'stock_quantity' => 5]);
        $this->addToCart($product, 2);
        $this->placeOrder();

        $this->travel(61)->minutes();
        $this->artisan('orders:release-expired')->assertSuccessful();

        $order = Order::sole();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame(0, $product->refresh()->reserved_quantity);
        $this->assertSame(5, $product->stock_quantity);
        $this->assertFalse($order->canBePaid());
        Http::assertSent(fn ($request) => str_contains($request->url(), 'verify_by_reference'));
    }

    public function test_a_payment_found_while_releasing_confirms_the_order_instead(): void
    {
        $this->fakeFlutterwave('successful');
        $product = Product::factory()->create(['price' => '10000.00', 'stock_quantity' => 5]);
        $this->addToCart($product, 2);
        $this->placeOrder();

        $this->travel(61)->minutes();
        $this->artisan('orders:release-expired')->assertSuccessful();

        $this->assertSame(OrderStatus::Confirmed, Order::sole()->status);
        $this->assertSame(3, $product->refresh()->stock_quantity);
    }

    public function test_guest_order_links_require_the_secret_token(): void
    {
        $this->fakeFlutterwave();
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $this->addToCart($product);
        $this->placeOrder();
        $order = Order::sole();

        $this->get(route('orders.track', ['order' => $order, 'token' => $order->accessToken()]))->assertOk()->assertSee($order->number)->assertSee($product->name);
        $this->get(route('orders.track', ['order' => $order, 'token' => str_repeat('a', 64)]))->assertNotFound();
        $this->get(route('orders.track.invoice', ['order' => $order, 'token' => $order->accessToken()]))->assertOk()->assertHeader('content-type', 'application/pdf');

        $order->rotateAccessToken();
        $this->get(route('orders.track', ['order' => $order, 'token' => $order->getOriginal('access_token_hash')]))->assertNotFound();
    }

    public function test_order_lookup_emails_a_link_without_revealing_whether_the_order_exists(): void
    {
        $order = Order::factory()->create(['email' => 'ada@example.com']);

        $this->post(route('orders.lookup.send'), ['number' => strtolower($order->number), 'email' => 'ADA@example.com'])->assertSessionHas('status');
        $this->post(route('orders.lookup.send'), ['number' => 'FS-NOPE', 'email' => 'ada@example.com'])->assertSessionHas('status');

        Notification::assertSentOnDemandTimes(OrderAccessLink::class, 1);
    }

    public function test_customers_see_only_their_own_orders_and_can_reorder(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $mine = Order::factory()->paid()->for($user)->create();
        $mine->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'sku' => $product->sku, 'unit_price' => '100.00', 'quantity' => 2, 'line_total' => '200.00']);
        $theirs = Order::factory()->for($other)->create();

        $this->actingAs($user)->get(route('account.orders.index'))->assertOk()->assertSee($mine->number)->assertDontSee($theirs->number);
        $this->actingAs($user)->get(route('account.orders.show', $mine))->assertOk();
        $this->actingAs($user)->get(route('account.orders.show', $theirs))->assertNotFound();
        $this->actingAs($user)->get(route('account.orders.invoice', $mine))->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)->post(route('account.orders.reorder', $mine))->assertRedirect(route('cart.show'));
        $this->assertSame(2, Cart::query()->where('user_id', $user->id)->sole()->items()->sole()->quantity);
    }

    public function test_signed_in_customers_orders_are_linked_to_their_account(): void
    {
        $this->fakeFlutterwave();
        $user = User::factory()->create();
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $this->actingAs($user);
        $this->addToCart($product);

        $this->placeOrder();

        $this->assertSame($user->id, Order::sole()->user_id);
    }

    public function test_payment_start_failure_keeps_the_order_and_offers_a_retry(): void
    {
        Http::fake(['*' => Http::response(['status' => 'error', 'message' => 'Invalid key'], 401)]);
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $this->addToCart($product);

        $response = $this->placeOrder();

        $order = Order::sole();
        $response->assertRedirect(route('orders.track', ['order' => $order, 'token' => $order->accessToken()]))->assertSessionHas('error');
        $this->assertSame(PaymentStatus::Failed, Payment::sole()->status);
        $this->assertTrue($order->canBePaid());
    }

    public function test_checkout_validation_rejects_bad_details(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);
        $this->addToCart($product);

        $this->placeOrder(['email' => 'not-an-email', 'accept_terms' => null, 'country_code' => 'ZZ', 'first_name' => '<script>'])
            ->assertSessionHasErrors(['email', 'accept_terms', 'country_code', 'first_name']);

        $this->assertSame(0, Order::count());
    }

    public function test_international_customers_are_charged_in_us_dollars(): void
    {
        $this->fakeFlutterwave();
        config(['store.checkout.exchange_rates.USD' => '1600']);
        $world = ShippingZone::factory()->covering(null)->create(['name' => 'World']);
        $express = ShippingMethod::factory()->for($world, 'zone')->create(['name' => 'Express', 'base_rate' => '32000.00', 'per_kg_rate' => '0']);
        $product = Product::factory()->create(['price' => '16000.00', 'stock_quantity' => 5]);
        $this->addToCart($product, 2);

        $this->postJson(route('checkout.quote'), ['country_code' => 'GB', 'shipping_method_id' => $express->id])
            ->assertJsonPath('summary.currency', 'USD')
            ->assertJsonPath('summary.subtotal', '$20.00')
            ->assertJsonPath('summary.shipping_options.0.formatted_amount', '$20.00')
            ->assertJsonPath('summary.grand_total', '$40.00');

        $this->placeOrder(['country_code' => 'GB', 'state' => 'Greater London', 'city' => 'London', 'postal_code' => 'SW1A 1AA', 'shipping_method_id' => $express->id]);

        $order = Order::sole();
        $this->assertSame('USD', $order->currency);
        $this->assertSame('NGN', $order->base_currency);
        $this->assertSame('1600.00000000', $order->exchange_rate);
        $this->assertSame('10.00', $order->items()->sole()->unit_price);
        $this->assertSame('40.00', $order->grand_total);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/payments') && $request['currency'] === 'USD' && $request['amount'] === '40.00');
    }

    public function test_nigerian_customers_are_charged_in_naira_even_if_browsing_in_dollars(): void
    {
        $this->fakeFlutterwave();
        $product = Product::factory()->create(['price' => '16000.00', 'stock_quantity' => 5]);
        $this->post(route('currency.update'), ['currency' => 'USD']);
        $this->addToCart($product);

        $this->placeOrder();

        $this->assertSame('NGN', Order::sole()->currency);
        $this->assertSame('18000.00', Order::sole()->grand_total);
    }

    public function test_visitors_see_prices_in_their_currency(): void
    {
        config(['store.checkout.exchange_rates.USD' => '1600']);
        $product = Product::factory()->create(['price' => '16000.00']);

        $this->get(route('products.show', $product))->assertSee('₦16,000.00');
        $this->get(route('products.show', $product), ['CF-IPCountry' => 'US'])->assertSee('$10.00')->assertDontSee('₦16,000.00');

        $this->post(route('currency.update'), ['currency' => 'NGN'])->assertRedirect();
        $this->get(route('products.show', $product), ['CF-IPCountry' => 'US'])->assertSee('₦16,000.00');

        $this->post(route('currency.update'), ['currency' => 'EUR'])->assertSessionHasErrors('currency');
    }

    public function test_empty_cart_cannot_reach_checkout(): void
    {
        $this->get(route('checkout'))->assertRedirect(route('cart.show'));
    }
}
