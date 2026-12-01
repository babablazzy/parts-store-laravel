<?php

namespace App\Services\Security;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Server-side validation of Cloudflare Turnstile tokens. A token proves a
 * challenge was solved only after Cloudflare's siteverify API confirms it;
 * the secret key never leaves the server.
 */
class TurnstileVerifier
{
    public const string ACTION = 'auth-gate';

    public function isConfigured(): bool
    {
        return filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key'));
    }

    /**
     * @return array{success: bool, errors: array<int, string>}
     */
    public function verify(string $token, ?string $ip, string $expectedHostname): array
    {
        if (! $this->isConfigured()) {
            Log::error('Turnstile keys are missing; the sign-in gate is refusing visitors.');

            return ['success' => false, 'errors' => ['not-configured']];
        }

        try {
            $result = Http::asForm()->timeout(8)->post(config('services.turnstile.verify_url'), [
                'secret' => config('services.turnstile.secret_key'),
                'response' => $token,
                'remoteip' => $ip,
                'idempotency_key' => (string) Str::uuid(),
            ])->json();
        } catch (ConnectionException $exception) {
            Log::warning('Turnstile siteverify request failed.', ['error' => $exception->getMessage()]);

            return ['success' => false, 'errors' => ['siteverify-unreachable']];
        }

        $errors = $result['error-codes'] ?? [];

        if (($result['success'] ?? false) !== true) {
            return ['success' => false, 'errors' => $errors ?: ['verification-failed']];
        }

        // Tokens must have been issued for this page and this site.
        if (isset($result['action']) && $result['action'] !== self::ACTION) {
            return ['success' => false, 'errors' => ['action-mismatch']];
        }

        // Cloudflare's published test keys report "example.com"; accept that only outside production.
        $allowedHostnames = app()->isProduction() ? [$expectedHostname] : [$expectedHostname, 'example.com'];

        if (isset($result['hostname']) && ! in_array($result['hostname'], $allowedHostnames, true)) {
            return ['success' => false, 'errors' => ['hostname-mismatch']];
        }

        return ['success' => true, 'errors' => []];
    }
}
