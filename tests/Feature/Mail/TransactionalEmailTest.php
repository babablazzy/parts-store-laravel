<?php

namespace Tests\Feature\Mail;

use App\Enums\ShipmentStatus;
use App\Models\EmailMessage;
use App\Models\EmailWebhookEvent;
use App\Models\Order;
use App\Notifications\OrderUpdate;
use App\Notifications\ShipmentUpdate;
use App\Services\Mail\EmailDeliveryLog;
use App\Services\Orders\OrderNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

class TransactionalEmailTest extends TestCase
{
    use RefreshDatabase;

    private const string SECRET = 'whsec_dGVzdC1zaWduaW5nLXNlY3JldC0xMjM0NTY3ODkw';

    private function orderWithItem(): Order
    {
        $order = Order::factory()->paid()->create(['customer_name' => 'Ada Obi', 'email' => 'ada@example.com']);
        $order->items()->create(['product_name' => 'LG 43 inch Power Board', 'sku' => 'PB-1', 'unit_price' => '12500.00', 'quantity' => 1, 'line_total' => '12500.00']);

        return $order;
    }

    private function send(object $notification): void
    {
        Notification::route('mail', ['ada@example.com' => 'Ada Obi'])->notify($notification);
    }

    public function test_order_emails_are_queued_and_use_the_branded_template(): void
    {
        $order = $this->orderWithItem();
        $notification = new OrderUpdate($order, 'paid');

        $this->assertInstanceOf(ShouldQueue::class, $notification);

        $html = (string) $notification->toMail(new AnonymousNotifiable)->render();
        $this->assertStringContainsString('Payment confirmed', $html);
        $this->assertStringContainsString($order->number, $html);
        $this->assertStringContainsString('LG 43 inch Power Board', $html);
        $this->assertStringContainsString(config('store.name'), $html);
        $this->assertStringContainsString('brand-bar', $html);
        $this->assertStringNotContainsString('card', strtolower(strip_tags($html)));
    }

    public function test_order_placement_queues_the_confirmation_email(): void
    {
        Notification::fake();
        $order = $this->orderWithItem();

        app(OrderNotifier::class)->send($order, 'placed');

        Notification::assertSentOnDemand(OrderUpdate::class, fn (OrderUpdate $notification, array $channels, AnonymousNotifiable $notifiable) => $notification->event === 'placed' && $notifiable->routes['mail'] === [$order->email => $order->customer_name]);
    }

    public function test_sent_emails_are_logged_and_duplicates_are_not_sent(): void
    {
        Mail::fake();
        $order = $this->orderWithItem();
        $shipment = $order->shipments()->create(['reference' => 'SHP-1', 'provider' => 'manual', 'waybill_number' => 'W1', 'status' => ShipmentStatus::Created]);

        $this->send(new ShipmentUpdate($shipment, ShipmentStatus::Created));
        $this->send(new ShipmentUpdate($shipment, ShipmentStatus::Created));

        $this->assertSame(1, EmailMessage::count());
        $message = EmailMessage::sole();
        $this->assertSame('sent', $message->status);
        $this->assertSame('ada@example.com', $message->recipient);
        $this->assertSame($order->id, $message->order_id);
        $this->assertSame("shipment:{$shipment->id}:created", $message->dedupe_key);
    }

    public function test_a_failed_email_is_recorded_and_may_be_retried(): void
    {
        $order = $this->orderWithItem();
        $notification = new OrderUpdate($order, 'paid');

        app(EmailDeliveryLog::class)->sending(Notification::route('mail', 'ada@example.com'), $notification, 'mail');
        $notification->failed(new RuntimeException('Resend API error 422'));

        $message = EmailMessage::sole();
        $this->assertSame('failed', $message->status);
        $this->assertSame('Resend API error 422', $message->error);

        // The same email can go out again after a failure.
        $this->assertTrue(app(EmailDeliveryLog::class)->sending(Notification::route('mail', 'ada@example.com'), new OrderUpdate($order, 'paid'), 'mail'));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, string>
     */
    private function signedHeaders(string $id, array $payload, ?int $timestamp = null): array
    {
        $timestamp ??= time();
        $signature = base64_encode(hash_hmac('sha256', "{$id}.{$timestamp}.".json_encode($payload), base64_decode(substr(self::SECRET, 6)), true));

        return ['svix-id' => $id, 'svix-timestamp' => (string) $timestamp, 'svix-signature' => "v1,{$signature}", 'Content-Type' => 'application/json'];
    }

    private function postWebhook(array $payload, array $headers): TestResponse
    {
        return $this->call('POST', route('webhooks.resend'), [], [], [], $this->transformHeadersToServerVars($headers), json_encode($payload));
    }

    public function test_resend_webhooks_update_delivery_status_once_and_reject_bad_signatures(): void
    {
        config(['services.resend.webhook_secret' => self::SECRET]);
        EmailMessage::create(['notification' => 'OrderUpdate', 'recipient' => 'ada@example.com', 'status' => 'sent', 'provider_message_id' => 'resend-msg-1']);
        $payload = ['type' => 'email.delivered', 'created_at' => now()->toIso8601String(), 'data' => ['email_id' => 'resend-msg-1']];

        $this->postWebhook($payload, ['svix-id' => 'msg_1', 'svix-timestamp' => (string) time(), 'svix-signature' => 'v1,bm90LXZhbGlk'])->assertUnauthorized();
        $this->postWebhook($payload, $this->signedHeaders('msg_old', $payload, time() - 3600))->assertUnauthorized();
        $this->assertSame('sent', EmailMessage::sole()->status);

        $this->postWebhook($payload, $this->signedHeaders('msg_1', $payload))->assertOk();
        $this->postWebhook($payload, $this->signedHeaders('msg_1', $payload))->assertOk();

        $this->assertSame('delivered', EmailMessage::sole()->status);
        $this->assertSame(1, EmailWebhookEvent::count());

        // A late "sent" event never moves a delivered email backwards.
        $late = ['type' => 'email.sent', 'data' => ['email_id' => 'resend-msg-1']];
        $this->postWebhook($late, $this->signedHeaders('msg_2', $late))->assertOk();
        $this->assertSame('delivered', EmailMessage::sole()->status);

        $bounce = ['type' => 'email.bounced', 'data' => ['email_id' => 'resend-msg-1', 'bounce' => ['message' => 'Mailbox does not exist']]];
        $this->postWebhook($bounce, $this->signedHeaders('msg_3', $bounce))->assertOk();
        $this->assertSame('bounced', EmailMessage::sole()->status);
        $this->assertSame('Mailbox does not exist', EmailMessage::sole()->error);
    }
}
