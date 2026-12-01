<?php

namespace App\Services\Setup;

use App\Enums\AdminRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ProductTypeSeeder;
use Database\Seeders\ShippingSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Shared steps for `php artisan app:setup` and the token-protected /setup.php page:
 * migrate (or wipe and migrate), seed, set the single admin account and refresh caches.
 */
class StoreSetup
{
    public const array SEED_CHOICES = ['none', 'essentials', 'demo'];

    public function databaseName(): string
    {
        return (string) config('database.connections.'.config('database.default').'.database');
    }

    public function currentAdmin(): ?User
    {
        try {
            return Schema::hasTable('users') ? User::storeAdmin() : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function userExists(string $email): bool
    {
        try {
            return Schema::hasTable('users') && User::query()->where('email', mb_strtolower(trim($email)))->exists();
        } catch (Throwable) {
            return false;
        }
    }

    public function adminPasswordRule(): Password
    {
        $rule = Password::min(12)->max(255)->letters()->mixedCase()->numbers();

        return app()->isProduction() ? $rule->uncompromised() : $rule;
    }

    /**
     * Checks the admin details without saving them. An empty password keeps an existing account's password.
     *
     * @throws ValidationException
     */
    public function validateAdmin(string $email, string $name, string $password, bool $accountWillExist): void
    {
        Validator::make(
            ['admin_email' => $email, 'admin_name' => $name, 'admin_password' => $password],
            [
                'admin_email' => ['required', 'email', 'max:255'],
                'admin_name' => ['required', 'string', 'max:255'],
                'admin_password' => [$accountWillExist ? 'nullable' : 'required', $this->adminPasswordRule()],
            ],
            ['admin_password.required' => 'Enter a password for the new admin account.'],
        )->validate();
    }

    /**
     * Creates or updates the admin account and moves the admin role to it.
     *
     * @throws ValidationException
     */
    public function saveAdmin(string $email, string $name, string $password): User
    {
        $email = mb_strtolower(trim($email));
        $existing = User::firstWhere('email', $email);
        $this->validateAdmin($email, $name, $password, $existing !== null);
        $current = User::storeAdmin();

        return DB::transaction(function () use ($current, $existing, $email, $name, $password): User {
            if ($current !== null && $current->email !== $email) {
                $current->forceFill(['role' => null])->save();
            }

            [$firstName, $lastName] = array_pad(explode(' ', trim($name), 2), 2, '');
            $admin = $existing ?? new User(['email' => $email]);
            $admin->fill(['name' => trim($name), 'first_name' => $firstName, 'last_name' => $lastName]);

            if ($password !== '') {
                $admin->password = $password;
            }

            $admin->forceFill([
                'role' => AdminRole::SuperAdmin,
                'is_active' => true,
                'email_verified_at' => $admin->email_verified_at ?? now(),
            ])->save();

            return $admin;
        });
    }

    /**
     * Seeder classes for a seed choice.
     *
     * @return array<int, class-string>
     *
     * @throws ValidationException
     */
    public function seedersFor(string $choice): array
    {
        if (! in_array($choice, self::SEED_CHOICES, true)) {
            throw ValidationException::withMessages(['seed' => 'Choose none, essentials or demo data.']);
        }

        if ($choice === 'demo' && app()->isProduction()) {
            throw ValidationException::withMessages(['seed' => 'The demo catalogue includes sample products and a test account with a known password, so it is not loaded in production.']);
        }

        return match ($choice) {
            'essentials' => [ProductTypeSeeder::class, ShippingSeeder::class],
            'demo' => [DatabaseSeeder::class],
            default => [],
        };
    }

    /**
     * Artisan commands that refresh caches after setup.
     *
     * @return array<int, array{0: string, 1: string, 2: array<string, mixed>}>
     */
    public function cacheSteps(): array
    {
        return array_values(array_filter([
            ['Clearing caches', 'optimize:clear', []],
            file_exists(public_path('storage')) ? null : ['Linking public storage', 'storage:link', []],
            app()->isProduction() ? ['Caching config, routes, views and events', 'optimize', []] : null,
        ]));
    }

    /**
     * Runs an Artisan command and returns whether it succeeded plus its output.
     *
     * @param  array<string, mixed>  $arguments
     * @return array{ok: bool, output: string}
     */
    public function runArtisan(string $command, array $arguments = []): array
    {
        try {
            $status = Artisan::call($command, $arguments);

            return ['ok' => $status === 0, 'output' => trim(Artisan::output())];
        } catch (Throwable $exception) {
            report($exception);

            return ['ok' => false, 'output' => $exception->getMessage()];
        }
    }
}
