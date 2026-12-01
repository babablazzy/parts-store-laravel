<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureProfileIsComplete;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\PreventAuthPageCaching;
use App\Http\Middleware\RejectHoneypotSubmissions;
use App\Http\Middleware\RequireHumanVerification;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        then: function (): void {
            // The token-protected /setup.php page runs without sessions or CSRF (see routes/setup.php).
            Route::middleware(AddSecurityHeaders::class)->group(base_path('routes/setup.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [AddSecurityHeaders::class]);

        // Payment providers cannot send a CSRF token; the webhook checks its own signature instead.
        $middleware->preventRequestForgery(except: ['webhooks/flutterwave', 'webhooks/resend']);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'active' => EnsureAccountIsActive::class,
            'profile.complete' => EnsureProfileIsComplete::class,
            'human' => RequireHumanVerification::class,
            'no-store' => PreventAuthPageCaching::class,
            'honeypot' => RejectHoneypotSubmissions::class,
        ]);

        // Signed-in visitors opening a sign-in page go to their own area.
        $middleware->redirectUsersTo(fn (Request $request) => $request->is('admin/*') && $request->user()?->isAdmin() ? route('admin.dashboard') : route('account.dashboard'));
        $middleware->redirectGuestsTo(fn () => route('login'));

        // Behind Cloudflare or a load balancer, trust forwarded client IPs from the proxy (set TRUSTED_PROXIES in production).
        $middleware->trustProxies(at: env('TRUSTED_PROXIES') ? explode(',', env('TRUSTED_PROXIES')) : null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
