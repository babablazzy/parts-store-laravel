<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Auth forms include a field hidden from people ("website"). Simple bots fill
 * every field, so a filled honeypot means the submission is rejected.
 */
class RejectHoneypotSubmissions
{
    public const string FIELD = 'website';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('POST') && filled($request->input(self::FIELD))) {
            Log::notice('Auth form honeypot triggered.', ['ip' => $request->ip(), 'path' => $request->path()]);

            throw ValidationException::withMessages(['email' => 'We could not process this request. Please try again.']);
        }

        return $next($request);
    }
}
