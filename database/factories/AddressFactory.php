<?php

namespace Database\Factories;

use App\Enums\AddressType;
use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'label' => 'Home',
            'recipient_name' => fake()->name(),
            'phone' => '+234 801 234 5678',
            'country_code' => 'NG',
            'state' => 'Lagos',
            'city' => 'Ikeja',
            'postal_code' => '100001',
            'street_address' => fake()->streetAddress(),
            'type' => AddressType::Residential,
        ];
    }
}
