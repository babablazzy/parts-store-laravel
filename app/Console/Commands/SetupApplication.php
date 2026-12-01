<?php

namespace App\Console\Commands;

use App\Services\Setup\StoreSetup;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Command-line version of the /setup.php page: optionally wipes the database,
 * runs migrations, seeds, sets the single admin account and refreshes caches.
 */
#[Signature('app:setup
    {--fresh : Wipe the database (drop every table) before migrating}
    {--seed=ask : Data to load: none, essentials or demo}
    {--skip-admin : Leave the admin account unchanged}
    {--admin-email= : Admin email address}
    {--admin-name= : Admin display name}
    {--force : Allow wiping the database in production}')]
#[Description('Wipe or migrate the database, set the admin account and clear caches')]
class SetupApplication extends Command
{
    public function handle(StoreSetup $setup): int
    {
        $database = $setup->databaseName();
        $this->components->info('Environment: '.app()->environment().' · Database: '.config('database.default').' / '.$database);

        try {
            $seeders = $setup->seedersFor($this->seedChoice());
            $admin = $this->option('skip-admin') ? null : $this->askForAdmin($setup);
        } catch (ValidationException $exception) {
            foreach ($exception->validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            if (! $this->confirmWipe($database) || ! $this->backUpBeforeWipe($setup)
                || ! $this->step($setup, 'Wiping the database and running migrations', 'migrate:fresh', ['--force' => true])) {
                return self::FAILURE;
            }
        } elseif (! $this->step($setup, 'Running migrations', 'migrate', ['--force' => true])) {
            return self::FAILURE;
        }

        foreach ($seeders as $seeder) {
            if (! $this->step($setup, 'Seeding '.class_basename($seeder), 'db:seed', ['--class' => $seeder, '--force' => true])) {
                return self::FAILURE;
            }
        }

        if ($admin !== null) {
            $user = $setup->saveAdmin(...$admin);
            $this->components->info("{$user->email} is the admin".($admin[2] !== '' ? ' (password updated).' : '.'));
        }

        foreach ($setup->cacheSteps() as [$label, $command, $arguments]) {
            if (! $this->step($setup, $label, $command, $arguments)) {
                return self::FAILURE;
            }
        }

        $this->newLine();
        $this->components->info('Setup complete.'.(app()->isProduction() ? ' Run `php artisan app:check-production` to confirm the live settings.' : ''));

        return self::SUCCESS;
    }

    private function seedChoice(): string
    {
        $choice = (string) $this->option('seed');

        if ($choice !== 'ask') {
            return $choice;
        }

        return $this->input->isInteractive()
            ? (string) select('Load data?', [
                'none' => 'Nothing',
                'essentials' => 'Essentials only: product types and shipping zones',
                'demo' => 'Demo catalogue (local testing only)',
            ], default: $this->option('fresh') ? 'essentials' : 'none')
            : 'none';
    }

    /**
     * Collects and validates the admin details before anything is changed.
     *
     * @return array{0: string, 1: string, 2: string}|null email, name, password ('' keeps the current one)
     *
     * @throws ValidationException
     */
    private function askForAdmin(StoreSetup $setup): ?array
    {
        $current = $setup->currentAdmin();
        $interactive = $this->input->isInteractive();

        $email = mb_strtolower(trim((string) ($this->option('admin-email')
            ?? ($interactive ? text('Admin email', default: $current?->email ?? '', required: true) : $current?->email))));

        if ($email === '') {
            $this->components->warn('No admin email given: admin account left unchanged.');

            return null;
        }

        $accountWillExist = ! $this->option('fresh') && $setup->userExists($email);
        $name = trim((string) ($this->option('admin-name')
            ?? ($interactive ? text('Admin name', default: $current?->email === $email ? $current->name : '', required: true) : 'Store Owner')));

        $plainPassword = $interactive
            ? password($accountWillExist ? 'New password (leave empty to keep the current one)' : 'Password', required: ! $accountWillExist)
            : (string) (getenv('ADMIN_PASSWORD') ?: env('ADMIN_PASSWORD', ''));

        if ($plainPassword !== '' && $interactive && password('Confirm password', required: true) !== $plainPassword) {
            throw ValidationException::withMessages(['admin_password' => 'Passwords did not match. Nothing was changed.']);
        }

        $setup->validateAdmin($email, $name, $plainPassword, $accountWillExist);

        if ($current !== null && $current->email !== $email && $interactive
            && ! confirm("Make {$email} the admin? {$current->email} becomes a regular customer.", default: false)) {
            $this->components->warn('Admin account left unchanged.');

            return null;
        }

        return [$email, $name, $plainPassword];
    }

    private function confirmWipe(string $database): bool
    {
        if (app()->isProduction() && ! $this->option('force')) {
            $this->components->error('Refusing to wipe a production database. Re-run with --fresh --force if you really mean it.');

            return false;
        }

        $this->components->warn("This permanently deletes every table and row in \"{$database}\" (orders, customers, products, settings).");

        if ($this->input->isInteractive()) {
            if (text("Type the database name ({$database}) to confirm", required: true) !== $database) {
                $this->components->error('Name did not match. Nothing was deleted.');

                return false;
            }

            return true;
        }

        if (! $this->option('force')) {
            $this->components->error('Wiping without a prompt needs --force.');

            return false;
        }

        return true;
    }

    private function backUpBeforeWipe(StoreSetup $setup): bool
    {
        if (config('database.default') !== 'mysql') {
            return true;
        }

        $wanted = app()->isProduction() || ! $this->input->isInteractive() || confirm('Back up the database first?', default: true);

        if ($wanted && ! $this->step($setup, 'Backing up the database', 'backup:database', ['--no-prune' => true])) {
            $this->components->error('Backup failed, so the database was not wiped.');

            return false;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function step(StoreSetup $setup, string $label, string $command, array $arguments = []): bool
    {
        $result = ['ok' => false, 'output' => ''];
        $this->components->task($label, function () use ($setup, $command, $arguments, &$result): bool {
            $result = $setup->runArtisan($command, $arguments);

            return $result['ok'];
        });

        if (! $result['ok']) {
            $this->components->error("{$label} failed: ".($result['output'] !== '' ? $result['output'] : "run `php artisan {$command}` to see why."));
        }

        return $result['ok'];
    }
}
