<?php

namespace Database\Factories;

use App\Models\ShippingZone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShippingZone>
 */
class ShippingZoneFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => fake()->unique()->city().' zone', 'is_active' => true, 'sort_order' => 0];
    }

    /**
     * Cover a country (and optionally one region of it); null covers every country.
     */
    public function covering(?string $countryCode, ?string $region = null): static
    {
        return $this->afterCreating(fn (ShippingZone $zone) => $zone->rules()->create(['country_code' => $countryCode, 'region' => $region]));
    }
}
