<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accounts missing a phone number or country (for example, new Google
 * sign-ups) are sent to finish their profile before using the account area.
 */
class EnsureProfileIsComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->hasCompletedProfile()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Please finish setting up your account first.', 'redirect' => route('account.complete-profile')], 409);
        }

        if ($request->isMethod('GET')) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route('account.complete-profile');
    }
}
