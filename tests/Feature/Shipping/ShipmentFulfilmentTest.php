<?php

namespace Tests\Feature\Shipping;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShipmentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\ShippingProviderRequest;
use App\Models\ShippingRateQuote;
use App\Models\User;
use App\Notifications\ShipmentUpdate;
use App\Services\Shipping\Gig\GigLogisticsCarrier;
use App\Services\Shipping\ShipmentTrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ShipmentFulfilmentTest extends TestCase
{
    use RefreshDatabase;

    private const string BASE = 'https://gig.test';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Notification::fake();
        $this->admin = User::factory()->admin()->create();
        config([
            'services.gig.enabled' => true,
            'services.gig.base_url' => self::BASE,
            'services.gig.email' => 'merchant@example.test',
            'services.gig.password' => 'secret-password',
            'shipping.origin' => [
                'name' => 'Femi Store', 'phone' => '+2348000000000', 'address' => '1 Dispatch Road', 'city' => 'Ikeja', 'state' => 'Lagos',
                'latitude' => '6.60', 'longitude' => '3.35', 'gig_station_id' => '4',
            ],
        ]);
    }

    private function paidOrder(string $country = 'NG', array $productAttributes = []): Order
    {
        $product = Product::factory()->create(['weight' => '1.500', 'length' => '40', 'width' => '20', 'height' => '10'] + $productAttributes);
        $order = Order::factory()->paid()->create();
        $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'sku' => $product->sku, 'unit_price' => '10000.00', 'quantity' => 1, 'line_total' => '10000.00', 'unit_weight' => '1.500']);
        $order->addresses()->create([
            'type' => 'shipping', 'recipient_name' => 'Ada Obi', 'phone' => '+2348011111111', 'country_code' => $country,
            'state' => $country === 'NG' ? 'Kano' : 'Ontario', 'city' => $country === 'NG' ? 'Kano' : 'Toronto', 'postal_code' => $country === 'NG' ? null : 'M5V 3L9', 'street_address' => '5 Market Street',
        ]);

        return $order;
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function package(string $carrier = 'gig', array $extra = []): array
    {
        return array_merge(['carrier' => $carrier, 'weight' => '1.5', 'length' => '40', 'width' => '20', 'height' => '10', 'destination_station_id' => 9, 'destination_latitude' => '12.0', 'destination_longitude' => '8.5'], $extra);
    }

    private function fakeGig(array $overrides = []): void
    {
        Http::fake($overrides + [
            self::BASE.'/login' => Http::response(['message' => 'ok', 'status' => 200, 'data' => ['access-token' => 'gig-token-123']]),
            self::BASE.'/localstations/get' => Http::response(['status' => 200, 'data' => [['StationId' => 9, 'StationName' => 'Kano', 'StateName' => 'Kano']]]),
            self::BASE.'/price/v3' => Http::response(['status' => 200, 'data' => ['GrandTotal' => 5400.5]]),
            self::BASE.'/capture/preshipment' => Http::response(['status' => 200, 'apiId' => 'abc', 'data' => ['Waybill' => 'WB123456', 'GrandTotal' => 5400.5]]),
            self::BASE.'/track/mobileShipment*' => Http::response(['status' => 200, 'data' => ['MobileShipmentTrackings' => [
                ['Status' => 'Shipment created', 'DateTime' => '2026-12-01T09:00:00Z', 'Location' => 'Ikeja'],
                ['Status' => 'Departed service centre', 'DateTime' => '2026-12-01T15:00:00Z', 'Location' => 'Ikeja'],
                ['Status' => 'Out for delivery', 'DateTime' => '2026-12-02T08:00:00Z', 'Location' => 'Kano'],
            ]]]),
        ]);
    }

    public function test_gig_signs_in_once_and_sends_the_documented_token_header(): void
    {
        $this->fakeGig();
        $order = $this->paidOrder();

        $this->actingAs($this->admin)->post(route('admin.orders.shipments.quote', $order), $this->package())->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('admin.orders.shipments.quote', $order), $this->package())->assertSessionHasNoErrors();

        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/price/v3') && $request->header('access-token') === ['gig-token-123']
            && $request['SenderStationId'] === 4 && $request['ReceiverStationId'] === 9 && $request['ShipmentItems'][0]['Weight'] === 1.5);

        $quote = ShippingRateQuote::query()->latest('id')->first();
        $this->assertTrue($quote->is_live);
        $this->assertSame('5400.50', $quote->amount);
    }

    public function test_provider_logs_never_contain_credentials_or_customer_details(): void
    {
        $this->fakeGig();
        $order = $this->paidOrder();

        $this->actingAs($this->admin)->post(route('admin.orders.shipments.quote', $order), $this->package());
        $quote = ShippingRateQuote::query()->latest('id')->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.orders.shipments.store', $order), $this->package('gig', ['quote_id' => $quote->id]));

        $logs = ShippingProviderRequest::query()->get()->toJson();
        $this->assertStringNotContainsString('secret-password', $logs);
        $this->assertStringNotContainsString('gig-token-123', $logs);
        $this->assertStringNotContainsString('Ada Obi', $logs);
        $this->assertStringNotContainsString('+2348011111111', $logs);
        $this->assertStringContainsString('[redacted]', $logs);
    }

    public function test_a_missing_destination_station_is_reported_without_calling_gig(): void
    {
        $this->fakeGig();
        $order = $this->paidOrder();

        $this->actingAs($this->admin)->post(route('admin.orders.shipments.quote', $order), $this->package('gig', ['destination_station_id' => null]))
            ->assertSessionHasErrors(['shipment' => 'GIG Logistics needs: destination GIG station. Set the origin in Admin → Settings and the destination on this order.']);

        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), '/price'));
    }

    public function test_gig_error_messages_are_shown_to_staff(): void
    {
        $this->fakeGig([self::BASE.'/price/v3' => Http::response(['status' => 400, 'message' => 'Receiver station is not serviceable'], 400)]);
        $order = $this->paidOrder();

        $this->actingAs($this->admin)->post(route('admin.orders.shipments.quote', $order), $this->package())
            ->assertSessionHasErrors(['shipment' => 'GIG Logistics: Receiver station is not serviceable']);
    }

    public function test_international_parcels_with_domestic_only_products_are_refused(): void
    {
        $this->fakeGig();
        $order = $this->paidOrder('CA', ['ships_internationally' => false]);

        $this->actingAs($this->admin)->post(route('admin.orders.shipments.quote', $order), $this->package())->assertSessionHasErrors('shipment');
        Http::assertNothingSent();
    }

    public function test_creating_a_shipment_saves_the_waybill_and_blocks_duplicates(): void
    {
        $this->fakeGig();
        $order = $this->paidOrder();
        $this->actingAs($this->admin)->post(route('admin.orders.shipments.quote', $order), $this->package());
        $quote = ShippingRateQuote::query()->latest('id')->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.orders.shipments.store', $order), $this->package('gig', ['quote_id' => $quote->id]))->assertSessionHasNoErrors();

        $shipment = Shipment::sole();
        $this->assertSame('WB123456', $shipment->waybill_number);
        $this->assertSame(ShipmentStatus::Created, $shipment->status);
        $this->assertSame($this->admin->id, $shipment->created_by);
        $this->assertSame(OrderStatus::Confirmed, $order->refresh()->status, 'Booking a shipment does not change the order status.');
        Notification::assertSentOnDemand(ShipmentUpdate::class, fn (ShipmentUpdate $notification) => $notification->status === ShipmentStatus::Created);

        $this->actingAs($this->admin)->post(route('admin.orders.shipments.store', $order), $this->package('gig', ['quote_id' => $quote->id]))
            ->assertSessionHasErrors('shipment');
        $this->assertSame(1, Shipment::count());
        Http::assertSentCount(3);
    }

    public function test_unpaid_orders_cannot_be_shipped(): void
    {
        $this->fakeGig();
        $order = $this->paidOrder();
        $order->forceFill(['status' => OrderStatus::PendingPayment, 'payment_status' => PaymentStatus::Pending])->save();

        $this->actingAs($this->admin)->post(route('admin.orders.shipments.store', $order), $this->package('manual', ['carrier_name' => 'Rider', 'waybill_number' => 'R1']))
            ->assertSessionHasErrors(['shipment' => 'Only paid orders can be shipped.']);
        $this->assertSame(0, Shipment::count());
    }

    public function test_a_timeout_leaves_a_pending_shipment_that_staff_must_resolve(): void
    {
        $this->fakeGig([self::BASE.'/capture/preshipment' => fn () => throw new ConnectionException('Timed out')]);
        $order = $this->paidOrder();
        $this->actingAs($this->admin)->post(route('admin.orders.shipments.quote', $order), $this->package());
        $quote = ShippingRateQuote::query()->latest('id')->firstOrFail();

        $this->actingAs($this->admin)->post(route('admin.orders.shipments.store', $order), $this->package('gig', ['quote_id' => $quote->id]))->assertSessionHasErrors('shipment');

        $shipment = Shipment::sole();
        $this->assertSame(ShipmentStatus::Pending, $shipment->status);
        $this->assertSame(1, ShippingProviderRequest::query()->where('operation', 'create_shipment')->count(), 'Shipment creation is never retried automatically.');

        // A new booking is blocked until the pending one is resolved.
        $this->actingAs($this->admin)->post(route('admin.orders.shipments.store', $order), $this->package('gig', ['quote_id' => $quote->id]))->assertSessionHasErrors('shipment');

        $this->actingAs($this->admin)->post(route('admin.shipments.resolve', $shipment), ['outcome' => 'attach', 'waybill_number' => 'WB-FOUND-1']);
        $this->assertSame('WB-FOUND-1', $shipment->refresh()->waybill_number);
        $this->assertSame(ShipmentStatus::Created, $shipment->status);
        $this->assertSame(PaymentStatus::Successful, $order->refresh()->payment_status, 'Carrier failures never touch the payment.');
    }

    public function test_tracking_sync_keeps_history_maps_statuses_and_emails_once_per_status(): void
    {
        $this->fakeGig();
        $order = $this->paidOrder();
        $shipment = $order->shipments()->create(['reference' => 'SHP-T1', 'provider' => 'gig', 'waybill_number' => 'WB123456', 'status' => ShipmentStatus::Created, 'next_tracking_at' => now()->subMinute()]);

        app(ShipmentTrackingService::class)->sync($shipment);
        app(ShipmentTrackingService::class)->sync($shipment->refresh());

        $shipment->refresh();
        $this->assertSame(ShipmentStatus::OutForDelivery, $shipment->status);
        $this->assertSame(3, $shipment->trackingEvents()->count(), 'Repeated syncs do not duplicate history.');
        $this->assertNotNull($shipment->next_tracking_at);
        Notification::assertSentOnDemandTimes(ShipmentUpdate::class, 1);

        $this->get(route('orders.track', ['order' => $order, 'token' => $order->accessToken()]))
            ->assertOk()->assertSee('Delivery tracking')->assertSee('WB123456')->assertSee('Out for delivery');
    }

    public function test_only_reliable_gig_wording_is_mapped(): void
    {
        $this->assertSame(ShipmentStatus::Delivered, GigLogisticsCarrier::mapStatus('Shipment delivered to receiver'));
        $this->assertSame(ShipmentStatus::OutForDelivery, GigLogisticsCarrier::mapStatus('Out for delivery'));
        $this->assertSame(ShipmentStatus::DeliveryFailed, GigLogisticsCarrier::mapStatus('Unsuccessful delivery attempt'));
        $this->assertSame(ShipmentStatus::Returned, GigLogisticsCarrier::mapStatus('Returned to sender'));
        $this->assertNull(GigLogisticsCarrier::mapStatus('Awaiting customs clearance'));
    }

    public function test_the_sync_command_only_queues_due_shipments(): void
    {
        $order = $this->paidOrder();
        $order->shipments()->create(['reference' => 'SHP-A', 'provider' => 'gig', 'waybill_number' => 'A', 'status' => ShipmentStatus::InTransit, 'next_tracking_at' => now()->subMinute()]);
        $order->shipments()->create(['reference' => 'SHP-B', 'provider' => 'gig', 'waybill_number' => 'B', 'status' => ShipmentStatus::InTransit, 'next_tracking_at' => now()->addHour()]);
        $order->shipments()->create(['reference' => 'SHP-C', 'provider' => 'gig', 'waybill_number' => 'C', 'status' => ShipmentStatus::Delivered, 'next_tracking_at' => now()->subMinute()]);

        $this->artisan('shipments:sync-tracking')->expectsOutputToContain('Queued 1 tracking refresh')->assertSuccessful();
    }

    public function test_manual_shipments_can_be_recorded_and_updated(): void
    {
        $order = $this->paidOrder();

        $this->actingAs($this->admin)->post(route('admin.orders.shipments.store', $order), $this->package('manual', ['carrier_name' => 'Dispatch rider', 'waybill_number' => 'RIDER-7', 'cost' => '1500']))->assertSessionHasNoErrors();
        $shipment = Shipment::sole();

        $this->actingAs($this->admin)->post(route('admin.shipments.status', $shipment), ['status' => 'delivered', 'note' => 'Signed by customer']);

        $this->assertSame(ShipmentStatus::Delivered, $shipment->refresh()->status);
        $this->assertNotNull($shipment->delivered_at);
        $this->actingAs($this->admin)->get(route('admin.orders.show', $order))->assertOk()->assertSee('RIDER-7')->assertSee('Signed by customer');
    }
}
