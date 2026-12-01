<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser security headers for every web response.
 *
 * The Content Security Policy allows scripts only from this site, the
 * per-request nonce (Vite tags and the Turnstile page), and Cloudflare
 * Turnstile. 'unsafe-eval' is required by Alpine.js, which evaluates its
 * x-* attribute expressions; inline <script> blocks without the nonce and
 * inline event-handler attributes are blocked.
 */
class AddSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $headers = [
            'Content-Security-Policy' => $this->contentSecurityPolicy($nonce),
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()',
            'Cross-Origin-Opener-Policy' => 'same-origin-allow-popups',
        ];

        if (app()->isProduction() && $request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        // Do not advertise the PHP version (production servers should also set expose_php=Off).
        $response->headers->remove('X-Powered-By');
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    private function contentSecurityPolicy(string $nonce): string
    {
        $turnstile = 'https://challenges.cloudflare.com';
        $devServer = Vite::isRunningHot() ? $this->viteDevServerOrigins() : [];
        $websocket = $this->reverbOrigin();
        $analytics = config('services.analytics.ga4_id') || config('services.analytics.gtm_id')
            ? ['https://www.googletagmanager.com', 'https://*.google-analytics.com', 'https://*.analytics.google.com']
            : [];

        $directives = [
            'default-src' => ["'self'"],
            'script-src' => ["'self'", "'nonce-{$nonce}'", "'unsafe-eval'", $turnstile, ...$analytics, ...$devServer],
            'style-src' => ["'self'", "'unsafe-inline'", ...$devServer],
            'img-src' => ["'self'", 'data:', 'blob:', 'https:'],
            'font-src' => ["'self'", 'data:', ...$devServer],
            'connect-src' => ["'self'", $turnstile, ...$websocket, ...$analytics, ...$devServer, ...array_map(fn (string $origin): string => str_replace('http', 'ws', $origin), $devServer)],
            'frame-src' => [$turnstile],
            'frame-ancestors' => ["'none'"],
            // Checkout posts here and is then redirected to Flutterwave's hosted payment page.
            'form-action' => ["'self'", 'https://accounts.google.com', 'https://*.flutterwave.com'],
            'base-uri' => ["'self'"],
            'object-src' => ["'none'"],
        ];

        $policy = collect($directives)->map(fn (array $sources, string $directive): string => $directive.' '.implode(' ', array_unique($sources)))->implode('; ');

        return app()->isProduction() ? "{$policy}; upgrade-insecure-requests" : $policy;
    }

    /**
     * The Reverb WebSocket origin used by the support chat.
     *
     * @return array<int, string>
     */
    private function reverbOrigin(): array
    {
        if (config('broadcasting.default') !== 'reverb') {
            return [];
        }

        $options = (array) config('broadcasting.connections.reverb.options');
        $host = (string) ($options['host'] ?? '');

        if ($host === '') {
            return [];
        }

        $secure = ($options['scheme'] ?? 'https') === 'https';
        $port = (int) ($options['port'] ?? ($secure ? 443 : 80));

        return [($secure ? 'wss://' : 'ws://').$host.(in_array($port, [80, 443], true) ? '' : ":{$port}")];
    }

    /**
     * @return array<int, string>
     */
    private function viteDevServerOrigins(): array
    {
        $hot = @file_get_contents(public_path('hot'));

        return $hot ? [rtrim(trim($hot), '/')] : [];
    }
}
