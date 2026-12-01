<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Security\TurnstileVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The single security-check page in front of all sign-in pages.
 */
class HumanVerificationController extends Controller
{
    private const string SESSION_KEY = 'human_verified_until';

    public static function isVerified(Request $request): bool
    {
        return $request->hasSession() && (int) $request->session()->get(self::SESSION_KEY, 0) > now()->getTimestamp();
    }

    public function show(Request $request, TurnstileVerifier $turnstile): View|RedirectResponse
    {
        $next = $this->safeNext($request->query('next'));

        if (app()->isProduction() && self::isVerified($request)) {
            return redirect()->to($next);
        }

        if (app()->isProduction() && ! $turnstile->isConfigured()) {
            Log::error('Turnstile keys are missing; the sign-in gate is refusing visitors.');
        }

        return view('auth.human-verification', [
            'next' => $next,
            'siteKey' => config('services.turnstile.site_key'),
            'configured' => $turnstile->isConfigured(),
            'enforced' => app()->isProduction(),
            'rayId' => $this->rayId($request),
            'ipAddress' => $request->ip(),
            'checkedAt' => now()->utc(),
            'browser' => $this->browserSummary((string) $request->userAgent()),
        ]);
    }

    public function verify(Request $request, TurnstileVerifier $turnstile): RedirectResponse
    {
        $validated = $request->validate([
            'cf-turnstile-response' => ['required', 'string', 'max:2048'],
            'next' => ['nullable', 'string', 'max:2048'],
        ], ['cf-turnstile-response.required' => 'Complete the security check to continue.']);

        $next = $this->safeNext($validated['next'] ?? null);
        $result = $turnstile->verify($validated['cf-turnstile-response'], $request->ip(), $request->getHost());

        if (! $result['success']) {
            Log::notice('Turnstile verification failed.', ['ip' => $request->ip(), 'errors' => $result['errors'], 'ray' => $this->rayId($request)]);

            return redirect()->route('human.show', ['next' => $next])
                ->withErrors(['turnstile' => in_array('not-configured', $result['errors'], true)
                    ? 'The security check is temporarily unavailable. Please try again later.'
                    : 'We could not verify you. Press Refresh and try again.']);
        }

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, now()->addMinutes(config('services.turnstile.lifetime'))->getTimestamp());

        return redirect()->to($next);
    }

    /**
     * Only same-site paths may be used as the destination.
     */
    private function safeNext(mixed $next): string
    {
        if (is_string($next) && str_starts_with($next, '/') && ! str_starts_with($next, '//') && ! str_contains($next, '\\')
            && ! str_starts_with($next, '/verify-human')) {
            return $next;
        }

        return route('login', absolute: false);
    }

    /**
     * Cloudflare's Ray ID when the site is behind Cloudflare, otherwise a request ID of our own.
     */
    private function rayId(Request $request): string
    {
        $cfRay = (string) $request->header('CF-Ray');

        if (preg_match('/^[A-Za-z0-9-]{8,40}$/', $cfRay)) {
            return $cfRay;
        }

        return $request->attributes->get('ray_id') ?? tap(Str::lower(bin2hex(random_bytes(8))), fn (string $id) => $request->attributes->set('ray_id', $id));
    }

    private function browserSummary(string $userAgent): string
    {
        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Microsoft Edge',
            str_contains($userAgent, 'OPR/') => 'Opera',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Chrome/') => 'Chrome',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => 'Unknown browser',
        };

        $platform = match (true) {
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Mac OS') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'Unknown device',
        };

        return "{$browser} on {$platform}";
    }
}
