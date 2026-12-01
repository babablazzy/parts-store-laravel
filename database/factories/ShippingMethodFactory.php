<?php

namespace Database\Factories;

use App\Enums\ShippingMethodType;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ShippingMethod>
 */
class ShippingMethodFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shipping_zone_id' => ShippingZone::factory(),
            'name' => 'Standard delivery',
            'code' => 'std-'.Str::lower(Str::random(8)),
            'type' => ShippingMethodType::FlatRate,
            'description' => 'Door delivery by courier.',
            'delivery_estimate' => '2–4 business days',
            'base_rate' => '2500.00',
            'per_kg_rate' => '0.00',
            'free_shipping_threshold' => null,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
