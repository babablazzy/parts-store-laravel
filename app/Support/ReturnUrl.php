<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Remembers where to send a visitor after signing in (?return=/product/x).
 * Only same-site paths are accepted, so the parameter cannot redirect elsewhere.
 */
class ReturnUrl
{
    public static function remember(Request $request): void
    {
        $return = $request->query('return');

        if (is_string($return) && str_starts_with($return, '/') && ! str_starts_with($return, '//') && ! str_contains($return, '\\')) {
            $request->session()->put('url.intended', url($return));
        }
    }
}
