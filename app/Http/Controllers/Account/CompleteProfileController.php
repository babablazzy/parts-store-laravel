<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\RegisterRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Collects the phone number and country that Google does not provide,
 * before a new Google account can use the account area.
 */
class CompleteProfileController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasCompletedProfile()) {
            return redirect()->route('account.dashboard');
        }

        return view('account.auth.complete-profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->merge([
            'phone' => is_string($request->phone) ? trim($request->phone) : $request->phone,
            'country_code' => is_string($request->country_code) ? strtoupper(trim($request->country_code)) : $request->country_code,
        ]);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:'.RegisterRequest::PHONE_PATTERN],
            'country_code' => ['required', 'string', 'size:2', Rule::in(array_keys(config('countries.list')))],
        ], [
            'phone.regex' => 'Enter a valid phone number, including the country code if outside Nigeria.',
            'country_code.in' => 'Choose a country from the list.',
        ]);

        $request->user()->update($validated);

        return redirect()->intended(route('account.dashboard'))->with('toast', 'Your account is ready.');
    }
}
