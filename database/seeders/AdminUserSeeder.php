<?php

namespace Database\Seeders;

use App\Enums\AdminRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Create the owner's Super Admin account from ADMIN_EMAIL / ADMIN_PASSWORD.
     * Credentials are never hard-coded; without them this seeder does nothing
     * (use `php artisan admin:create` instead).
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (blank($email) || blank($password)) {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD not set: skipping admin account. Run `php artisan admin:create` to create one.');

            return;
        }

        $user = User::firstOrCreate(['email' => $email], [
            'name' => env('ADMIN_NAME', 'Store Owner'),
            'password' => $password,
        ]);

        $user->forceFill(['role' => AdminRole::SuperAdmin, 'is_active' => true])->save();
    }
}
