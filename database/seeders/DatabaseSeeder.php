<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(['email' => 'test@example.com'], User::factory()->raw([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]));

        $this->call([
            AdminUserSeeder::class,
            CategorySeeder::class,
            BrandSeeder::class,
            ProductTypeSeeder::class,
            ProductSeeder::class,
            ProductSpecificationSeeder::class,
            ProductImageSeeder::class,
            ShippingSeeder::class,
        ]);
    }
}
