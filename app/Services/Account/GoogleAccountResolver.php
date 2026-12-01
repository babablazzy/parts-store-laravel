<?php

namespace App\Services\Account;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use RuntimeException;

/**
 * Finds, links or creates the customer account for a Google sign-in.
 *
 * Rules:
 *  - Google must report the email address as verified.
 *  - An existing account with the same email is linked (Google has proven the
 *    visitor owns that inbox) and its email is marked verified.
 *  - The admin account can never be signed in through Google; it uses email and password.
 *  - Deactivated accounts are refused.
 */
class GoogleAccountResolver
{
    /**
     * @return array{user: User, created: bool}
     *
     * @throws RuntimeException with a customer-facing message when sign-in must be refused.
     */
    public function resolve(SocialiteUser $googleUser): array
    {
        $raw = method_exists($googleUser, 'getRaw') ? $googleUser->getRaw() : ($googleUser->user ?? []);
        $email = Str::lower(trim((string) $googleUser->getEmail()));
        $googleId = (string) $googleUser->getId();

        if ($googleId === '' || $email === '' || ! filter_var($raw['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            throw new RuntimeException('Google did not confirm an email address for this account. Please use a verified Google account or sign up with email.');
        }

        return DB::transaction(function () use ($googleUser, $raw, $email, $googleId): array {
            $user = User::query()->where('google_id', $googleId)->lockForUpdate()->first()
                ?? User::query()->where('email', $email)->lockForUpdate()->first();

            if ($user !== null) {
                $this->assertAllowed($user);

                $user->forceFill([
                    'google_id' => $googleId,
                    'avatar_url' => $googleUser->getAvatar() ?: $user->avatar_url,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();

                return ['user' => $user, 'created' => false];
            }

            [$firstName, $lastName] = $this->names($googleUser, $raw);

            $user = new User(['first_name' => $firstName, 'last_name' => $lastName, 'email' => $email]);
            $user->forceFill([
                'name' => trim("{$firstName} {$lastName}") ?: $email,
                'google_id' => $googleId,
                'avatar_url' => $googleUser->getAvatar(),
                'email_verified_at' => now(),
                'password' => null,
            ])->save();

            return ['user' => $user, 'created' => true];
        });
    }

    private function assertAllowed(User $user): void
    {
        if ($user->role !== null) {
            throw new RuntimeException('The admin account can’t use Google sign-in. Please sign in with your email and password.');
        }

        if (! $user->isActive()) {
            throw new RuntimeException('This account has been deactivated. Contact us if you think this is a mistake.');
        }
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{0: string, 1: ?string}
     */
    private function names(SocialiteUser $googleUser, array $raw): array
    {
        $clean = fn (?string $value): ?string => filled($value)
            ? Str::limit(trim(preg_replace("/[^\pL\pM' .\-]/u", '', $value)), 100, '')
            : null;

        $first = $clean($raw['given_name'] ?? null) ?? $clean(Str::before((string) $googleUser->getName(), ' ')) ?? 'Customer';
        $last = $clean($raw['family_name'] ?? null) ?? $clean(Str::after((string) $googleUser->getName(), ' ') ?: null);

        return [$first, $last];
    }
}
