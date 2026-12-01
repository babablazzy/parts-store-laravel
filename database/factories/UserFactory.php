<?php

namespace Database\Factories;

use App\Enums\AdminRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+234 801 234 5678',
            'country_code' => 'NG',
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * A staff account with the given role (Super Admin by default).
     */
    public function admin(AdminRole $role = AdminRole::SuperAdmin): static
    {
        return $this->state(fn (): array => ['role' => $role, 'is_active' => true]);
    }

    /**
     * A Google sign-up that has not yet added a phone number and country.
     */
    public function fromGoogle(string $googleId = '1234567890'): static
    {
        return $this->state(fn (): array => ['google_id' => $googleId, 'password' => null, 'phone' => null, 'country_code' => null]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
