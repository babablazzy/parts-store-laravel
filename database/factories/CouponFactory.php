<?php

namespace Database\Factories;

use App\Enums\CouponScope;
use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'SAVE'.Str::upper(Str::random(6)),
            'description' => 'Test coupon',
            'type' => CouponType::Percentage,
            'value' => '10.00',
            'minimum_order_amount' => null,
            'maximum_discount' => null,
            'starts_at' => null,
            'expires_at' => null,
            'usage_limit' => null,
            'per_customer_limit' => null,
            'applies_to' => CouponScope::All,
            'is_active' => true,
        ];
    }

    public function fixed(string $amount): static
    {
        return $this->state(fn (): array => ['type' => CouponType::Fixed, 'value' => $amount]);
    }
}
