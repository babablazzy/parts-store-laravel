<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => 'FS-'.Str::upper(Str::random(8)),
            'access_token_hash' => hash('sha256', 'test-token'),
            'checkout_key' => (string) Str::uuid(),
            'customer_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+2348012345678',
            'currency' => 'NGN',
            'base_currency' => 'NGN',
            'exchange_rate' => '1',
            'subtotal' => '10000.00',
            'discount_total' => '0.00',
            'shipping_total' => '2500.00',
            'tax_total' => '0.00',
            'grand_total' => '12500.00',
            'refunded_total' => '0.00',
            'shipping_method_name' => 'Standard delivery',
            'shipping_is_estimate' => true,
            'status' => OrderStatus::PendingPayment,
            'payment_status' => PaymentStatus::Pending,
            'payment_method' => 'flutterwave',
            'placed_at' => now(),
            'reservation_expires_at' => now()->addHour(),
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (): array => [
            'status' => OrderStatus::Confirmed,
            'payment_status' => PaymentStatus::Successful,
            'paid_at' => now(),
            'stock_deducted' => true,
            'reservation_expires_at' => null,
        ]);
    }
}
