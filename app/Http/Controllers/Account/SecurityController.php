<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Rules\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.security', ['user' => $request->user()]);
    }

    /**
     * Change the password, or set a first one for accounts created with Google
     * (which have no current password to confirm).
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $hadPassword = $user->hasPassword();

        $request->validateWithBag('password', [
            'current_password' => $hadPassword ? ['required', 'current_password'] : ['prohibited'],
            'password' => ['required', 'confirmed', PasswordPolicy::rules(), ...($hadPassword ? ['different:current_password'] : [])],
        ]);

        $user->forceFill([
            'password' => $request->input('password'),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        return back()->with('toast', $hadPassword ? 'Your password has been changed.' : 'Password set. You can now also sign in with your email.');
    }
}
