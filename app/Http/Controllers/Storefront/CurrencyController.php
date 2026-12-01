<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Support\Currency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Remembers the visitor's display currency for this session.
 */
class CurrencyController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate(['currency' => ['required', 'string', Rule::in(Currency::supported())]]);

        $request->session()->put(Currency::SESSION_KEY, $validated['currency']);

        return back();
    }
}
