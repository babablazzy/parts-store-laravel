<?php

namespace App\Console\Commands;

use App\Enums\AdminRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('admin:create {email? : Email address} {--name= : Display name} {--transfer : Move the admin role from the current admin to this account}')]
#[Description('Create the store\'s single Super Admin, or hand the admin role to another account')]
class CreateAdminUser extends Command
{
    public function handle(): int
    {
        $email = mb_strtolower(trim((string) ($this->argument('email') ?? text('Email address', required: true))));
        $current = User::storeAdmin();

        if ($current !== null && $current->email !== $email && ! $this->option('transfer')) {
            $this->components->error("The store already has an admin ({$current->email}). There can only be one. Re-run with --transfer to hand the role to {$email}.");

            return self::FAILURE;
        }

        $user = User::firstWhere('email', $email);

        if ($user === null) {
            $name = $this->option('name') ?? text('Name', required: true);
            $plainPassword = password('Password (min. 12 characters)', required: true);

            $validator = Validator::make(
                ['email' => $email, 'password' => $plainPassword],
                ['email' => ['required', 'email', Rule::unique('users')], 'password' => [Password::min(12)->letters()->mixedCase()->numbers()]],
            );

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $this->components->error($error);
                }

                return self::FAILURE;
            }

            $user = User::create(['name' => $name, 'email' => $email, 'password' => $plainPassword]);
        }

        DB::transaction(function () use ($current, $user): void {
            if ($current !== null && ! $current->is($user)) {
                $current->forceFill(['role' => null])->save();
            }

            $user->forceFill(['role' => AdminRole::SuperAdmin, 'is_active' => true, 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        });

        $this->components->info($current !== null && ! $current->is($user)
            ? "{$user->email} is now the admin. {$current->email} is a regular customer account."
            : "{$user->email} is the admin.");

        return self::SUCCESS;
    }
}
