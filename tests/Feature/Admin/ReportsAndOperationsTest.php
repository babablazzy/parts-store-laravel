<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Backup\DatabaseBackup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ReportsAndOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function paidOrder(string $total, string $currency = 'NGN', string $rate = '1', ?string $refunded = null): Order
    {
        $product = Product::factory()->create(['name' => 'Board '.$total]);
        $order = Order::factory()->paid()->create(['grand_total' => $total, 'currency' => $currency, 'exchange_rate' => $rate, 'refunded_total' => $refunded ?? '0.00']);
        $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'sku' => $product->sku, 'unit_price' => $total, 'quantity' => 1, 'line_total' => $total]);
        $payment = $order->payments()->create(['gateway' => 'flutterwave', 'reference' => $order->number.'-P', 'amount' => $total, 'currency' => $currency, 'status' => PaymentStatus::Successful, 'paid_at' => now()]);

        if ($refunded !== null) {
            $payment->refunds()->create(['amount' => $refunded, 'method' => 'manual', 'status' => 'completed', 'reason' => 'Test']);
        }

        return $order;
    }

    public function test_reports_separate_gross_refunds_and_net_and_ignore_unpaid_orders(): void
    {
        $this->paidOrder('10000.00');
        $this->paidOrder('20.00', 'USD', '1600', refunded: '5.00');   // ₦32,000 gross, ₦8,000 refunded
        Order::factory()->create(['grand_total' => '99999.00']);        // awaiting payment: not revenue

        $admin = User::factory()->admin()->create();
        $response = $this->actingAs($admin)->get(route('admin.reports.index', ['range' => '7d']))->assertOk();

        $response->assertSee('₦42,000.00')   // gross
            ->assertSee('₦8,000.00')            // refunds
            ->assertSee('₦34,000.00')           // net
            ->assertSee('₦21,000.00')           // average of 2 paid orders
            ->assertDontSee('₦99,999.00');
    }

    public function test_csv_exports_neutralise_spreadsheet_formulas(): void
    {
        Order::factory()->paid()->create(['customer_name' => '=HYPERLINK("http://evil.test")']);
        $admin = User::factory()->admin()->create();

        $csv = $this->actingAs($admin)->get(route('admin.reports.export', ['type' => 'orders', 'range' => '7d']))->assertOk()->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
    }

    public function test_reports_require_permission(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.reports.index'))->assertForbidden();
    }

    public function test_every_admin_page_is_closed_to_customers_and_guests(): void
    {
        $customer = User::factory()->create();
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'admin') && in_array('GET', $route->methods(), true) && ! str_contains($route->uri(), 'login') && ! str_contains($route->uri(), '{'));

        $this->assertGreaterThan(15, $routes->count());

        foreach ($routes as $route) {
            $this->get('/'.$route->uri())->assertRedirect(route('login'));
            $this->actingAs($customer)->get('/'.$route->uri())->assertForbidden();
            auth()->logout();
        }
    }

    public function test_the_analytics_purchase_event_is_emitted_once_and_without_personal_data(): void
    {
        config(['services.analytics.ga4_id' => 'G-TEST123']);
        $customer = User::factory()->create();
        $order = Order::factory()->paid()->for($customer)->create(['customer_name' => 'Ada Obi', 'email' => 'ada@example.com']);
        $order->items()->create(['product_name' => 'Power Board', 'sku' => 'PB-1', 'unit_price' => '12500.00', 'quantity' => 1, 'line_total' => '12500.00']);

        $first = $this->actingAs($customer)->get(route('account.orders.show', $order))->assertOk()->getContent();
        $second = $this->actingAs($customer)->get(route('account.orders.show', $order))->getContent();

        $this->assertStringContainsString('&quot;name&quot;:&quot;purchase&quot;', $first);
        $this->assertStringNotContainsString('&quot;name&quot;:&quot;purchase&quot;', $second);
        preg_match('/data-analytics-event="([^"]*purchase[^"]*)"/', $first, $match);
        $this->assertStringNotContainsString('ada@example.com', html_entity_decode($match[1]));
        $this->assertStringNotContainsString('Ada Obi', html_entity_decode($match[1]));
    }

    public function test_analytics_is_off_until_configured(): void
    {
        $html = $this->get(route('home'))->getContent();

        $this->assertStringNotContainsString('name="analytics"', $html);
        $this->assertStringNotContainsString('googletagmanager', $html);
    }

    public function test_backup_retention_keeps_the_newest_files(): void
    {
        $directory = storage_path('framework/testing/backups');
        File::deleteDirectory($directory);
        File::ensureDirectoryExists($directory);
        config(['backup.path' => $directory, 'backup.retention_days' => 14, 'backup.keep_minimum' => 3]);

        foreach (range(1, 6) as $day) {
            $file = "{$directory}/store-2026010{$day}-000000.sql.gz";
            File::put($file, 'x');
            File::put(str_replace('.sql.gz', '.json', $file), '{}');
            touch($file, now()->subDays(40 - $day)->getTimestamp());
        }

        $deleted = app(DatabaseBackup::class)->prune();

        $this->assertCount(3, $deleted);
        $this->assertCount(3, File::glob("{$directory}/*.sql.gz"));
        $this->assertFileExists("{$directory}/store-20260106-000000.sql.gz");
        File::deleteDirectory($directory);
    }

    public function test_backups_refuse_non_mysql_connections(): void
    {
        $this->artisan('backup:database')->expectsOutputToContain('MySQL/MariaDB only')->assertFailed();
    }

    public function test_paid_order_status_counts_include_pending_dispatch(): void
    {
        Order::factory()->paid()->create(['status' => OrderStatus::Processing]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk()->assertSee('To dispatch now');
    }
}
