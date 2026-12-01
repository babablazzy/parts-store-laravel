<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Auth\HumanVerificationController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * In production, every sign-in page (and its form submissions) requires a
 * recently passed Cloudflare Turnstile check. Visitors are sent to the single
 * security-check page first and returned to where they were going afterwards.
 * Other environments skip the check.
 */
class RequireHumanVerification
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->isProduction() || HumanVerificationController::isVerified($request)) {
            return $next($request);
        }

        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            return redirect()->route('human.show', ['next' => $request->getRequestUri()]);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Please complete the security check and try again.'], 403);
        }

        return redirect()->route('human.show', ['next' => parse_url(url()->previous(), PHP_URL_PATH) ?: '/login'])
            ->withErrors(['turnstile' => 'Your security check expired. Please complete it again.']);
    }
}
