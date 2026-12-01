<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Wishlist>
 */
class WishlistFactory extends Factory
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
            'name' => ucfirst(fake()->unique()->word()).' list',
            'is_default' => false,
            'visibility' => 'private',
        ];
    }

    public function default(): static
    {
        return $this->state(fn (): array => ['name' => 'My wishlist', 'is_default' => true]);
    }
}
