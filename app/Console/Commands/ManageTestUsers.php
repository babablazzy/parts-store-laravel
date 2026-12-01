<?php

namespace App\Console\Commands;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Temporary accounts for testing on a local machine. Refuses to run in
 * production. Remove them with: php artisan dev:test-users --remove
 *
 * Sign-in details (local testing only):
 *
 *   Customer       customer@femi-store.test   Test-Customer-2026
 *
 * Everyone signs in at /login. The store has a single admin account
 * (created with `php artisan admin:create`), so no test admin is made here.
 * Older test staff accounts (support@ / editor@) are removed by --remove.
 */
#[Signature('dev:test-users {--remove : Delete the test accounts and their support conversations}')]
#[Description('Create (or remove) a temporary local test customer account')]
class ManageTestUsers extends Command
{
    /**
     * Accounts removed by --remove (includes test staff accounts from earlier versions).
     *
     * @var array<int, string>
     */
    private const array LEGACY_EMAILS = ['support@femi-store.test', 'editor@femi-store.test'];

    /**
     * @var array<int, array{email: string, password: string, first_name: string, last_name: string, role: null}>
     */
    private const array ACCOUNTS = [
        ['email' => 'customer@femi-store.test', 'password' => 'Test-Customer-2026', 'first_name' => 'Tola', 'last_name' => 'Customer', 'role' => null],
    ];

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->components->error('Test accounts cannot be created or removed in production.');

            return self::FAILURE;
        }

        $emails = [...array_column(self::ACCOUNTS, 'email'), ...self::LEGACY_EMAILS];

        if ($this->option('remove')) {
            $users = User::query()->whereIn('email', $emails)->get();
            Conversation::query()->whereIn('user_id', $users->pluck('id'))->delete();
            $users->each->delete();
            $this->components->info("Removed {$users->count()} test ".str('account')->plural($users->count()).'.');

            return self::SUCCESS;
        }

        foreach (self::ACCOUNTS as $account) {
            $user = User::query()->firstOrNew(['email' => $account['email']]);
            $user->fill([
                'name' => "{$account['first_name']} {$account['last_name']}",
                'first_name' => $account['first_name'],
                'last_name' => $account['last_name'],
                'phone' => '+234 801 000 0000',
                'country_code' => 'NG',
                'password' => $account['password'],
            ]);
            $user->forceFill(['role' => $account['role'], 'is_active' => true, 'email_verified_at' => now()])->save();
        }

        $this->components->info('Test accounts are ready. Their sign-in details are in '.str_replace(base_path().DIRECTORY_SEPARATOR, '', __FILE__).'.');

        return self::SUCCESS;
    }
}
