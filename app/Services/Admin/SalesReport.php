<?php

namespace App\Services\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\SearchTerm;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Sales figures for a date range, in the base currency (NGN). Each order's
 * amounts are converted with the exchange rate stored on that order.
 *
 * - Gross sales: totals of orders whose payment was confirmed in the range.
 *   Orders still awaiting payment are never counted as revenue.
 * - Refunds: money refunded in the range (gateway or manual).
 * - Net revenue: gross sales minus refunds.
 *
 * Results are cached for ten minutes per range.
 */
class SalesReport
{
    /**
     * Payment states that mean money was received.
     *
     * @var array<int, string>
     */
    private const array PAID = ['successful', 'partially_refunded', 'refunded'];

    /**
     * @return array<string, mixed>
     */
    public function summary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return Cache::remember("reports.summary.{$from->toDateString()}.{$to->toDateString()}", now()->addMinutes(10), function () use ($from, $to): array {
            $paid = $this->paidOrders($from, $to);
            $gross = (float) (clone $paid)->sum(DB::raw('grand_total * exchange_rate'));
            $paidCount = (clone $paid)->count();
            $refunds = (float) DB::table('payment_refunds')
                ->join('payments', 'payments.id', '=', 'payment_refunds.payment_id')
                ->join('orders', 'orders.id', '=', 'payments.order_id')
                ->where('payment_refunds.status', '!=', 'failed')
                ->whereBetween('payment_refunds.created_at', [$from, $to])
                ->sum(DB::raw('payment_refunds.amount * orders.exchange_rate'));
            $placed = Order::query()->whereBetween('placed_at', [$from, $to]);

            return [
                'gross_sales' => round($gross, 2),
                'refunds' => round($refunds, 2),
                'net_revenue' => round($gross - $refunds, 2),
                'paid_orders' => $paidCount,
                'average_order_value' => $paidCount > 0 ? round($gross / $paidCount, 2) : 0.0,
                'orders_placed' => (clone $placed)->count(),
                'pending_payment' => (clone $placed)->where('status', OrderStatus::PendingPayment)->count(),
                'cancelled' => (clone $placed)->where('status', OrderStatus::Cancelled)->count(),
                'awaiting_dispatch' => Order::query()->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::ReadyForDispatch])->count(),
                'low_stock' => Product::query()->published()->lowStock()->count(),
                'out_of_stock' => Product::query()->published()->outOfStock()->where('allow_backorders', false)->count(),
                'best_products' => $this->bestSellers($from, $to, 'order_items.product_name', 'order_items.product_id'),
                'best_categories' => $this->bestSellers($from, $to, 'categories.name', 'categories.id', 'categories', 'products.category_id'),
                'best_brands' => $this->bestSellers($from, $to, 'brands.name', 'brands.id', 'brands', 'products.brand_id'),
                'recent_customers' => User::query()->whereNull('role')->whereBetween('created_at', [$from, $to])->latest()->limit(8)->get(['id', 'name', 'email', 'created_at'])->toArray(),
                'top_searches' => SearchTerm::query()->where('last_searched_at', '>=', $from)->orderByDesc('searches')->limit(10)->get(['term', 'searches', 'last_result_count'])->toArray(),
                'zero_result_searches' => SearchTerm::query()->where('last_searched_at', '>=', $from)->where('last_result_count', 0)->orderByDesc('zero_result_searches')->limit(10)->get(['term', 'zero_result_searches', 'last_searched_at'])->toArray(),
            ];
        });
    }

    /**
     * Orders whose payment was confirmed in the range.
     *
     * @return Builder<Order>
     */
    public function paidOrders(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return Order::query()->whereIn('payment_status', self::PAID)->whereBetween('paid_at', [$from, $to]);
    }

    /**
     * @return array<int, array{name: string, quantity: int, revenue: float}>
     */
    private function bestSellers(CarbonImmutable $from, CarbonImmutable $to, string $nameColumn, string $groupColumn, ?string $joinTable = null, ?string $joinKey = null): array
    {
        $query = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.payment_status', self::PAID)
            ->whereBetween('orders.paid_at', [$from, $to]);

        if ($joinTable !== null) {
            $query->join('products', 'products.id', '=', 'order_items.product_id')->join($joinTable, "{$joinTable}.id", '=', $joinKey);
        }

        return $query
            ->groupBy($groupColumn, $nameColumn)
            ->selectRaw("{$nameColumn} as name, SUM(order_items.quantity) as quantity, SUM(order_items.line_total * orders.exchange_rate) as revenue")
            ->orderByDesc('revenue')
            ->limit(8)
            ->get()
            ->map(fn (object $row): array => ['name' => (string) $row->name, 'quantity' => (int) $row->quantity, 'revenue' => round((float) $row->revenue, 2)])
            ->all();
    }

    /**
     * Rows for the orders CSV export (no payment credentials; customer details limited to what staff already see).
     *
     * @return \Generator<int, array<int, string|int|float|null>>
     */
    public function orderRows(CarbonImmutable $from, CarbonImmutable $to): \Generator
    {
        yield ['Order', 'Placed', 'Paid', 'Status', 'Payment', 'Customer', 'Email', 'Currency', 'Total', 'Refunded', 'Exchange rate', 'Total (NGN)', 'Refunded (NGN)'];

        foreach (Order::query()->whereBetween('placed_at', [$from, $to])->orderBy('placed_at')->lazy(500) as $order) {
            yield [
                $order->number,
                $order->placed_at?->toDateTimeString(),
                $order->paid_at?->toDateTimeString(),
                $order->status->label(),
                $order->payment_status->label(),
                $order->customer_name,
                $order->email,
                $order->currency,
                (string) $order->grand_total,
                (string) $order->refunded_total,
                (string) $order->exchange_rate,
                number_format((float) $order->grand_total * (float) $order->exchange_rate, 2, '.', ''),
                number_format((float) $order->refunded_total * (float) $order->exchange_rate, 2, '.', ''),
            ];
        }
    }

    /**
     * @return \Generator<int, array<int, string|int|float>>
     */
    public function productRows(CarbonImmutable $from, CarbonImmutable $to): \Generator
    {
        yield ['Product', 'SKU', 'Units sold', 'Revenue (NGN)'];

        $rows = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.payment_status', self::PAID)
            ->whereBetween('orders.paid_at', [$from, $to])
            ->groupBy('order_items.product_id', 'order_items.product_name', 'order_items.sku')
            ->selectRaw('order_items.product_name as name, order_items.sku as sku, SUM(order_items.quantity) as quantity, SUM(order_items.line_total * orders.exchange_rate) as revenue')
            ->orderByDesc('revenue')
            ->get();

        foreach ($rows as $row) {
            yield [(string) $row->name, (string) $row->sku, (int) $row->quantity, number_format((float) $row->revenue, 2, '.', '')];
        }
    }

    /**
     * Payment statuses counted as paid (exposed for tests and docs).
     *
     * @return array<int, PaymentStatus>
     */
    public static function paidStatuses(): array
    {
        return array_map(fn (string $value): PaymentStatus => PaymentStatus::from($value), self::PAID);
    }
}
