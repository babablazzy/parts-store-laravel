<?php

namespace App\Http\Controllers\Account\Auth;

use App\Http\Controllers\Controller;
use App\Services\Account\GoogleAccountResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Socialite;
use RuntimeException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * "Continue with Google" (OAuth 2.0 / OpenID Connect via Socialite).
 * Socialite stores a random state in the session and checks it on return,
 * which protects the callback against forged (CSRF) sign-in requests.
 */
class GoogleAuthController extends Controller
{
    public static function isEnabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(): SymfonyRedirect|RedirectResponse
    {
        if (! self::isEnabled()) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in is not available right now. Please use your email and password.']);
        }

        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    public function callback(Request $request, GoogleAccountResolver $resolver): RedirectResponse
    {
        if (! self::isEnabled()) {
            return redirect()->route('login');
        }

        if ($request->filled('error')) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in was cancelled.']);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $exception) {
            Log::notice('Google sign-in callback failed.', ['error' => $exception::class, 'ip' => $request->ip()]);

            return redirect()->route('login')->withErrors(['email' => 'Google sign-in expired or could not be completed. Please try again.']);
        }

        try {
            ['user' => $user, 'created' => $created] = $resolver->resolve($googleUser);
        } catch (RuntimeException $exception) {
            return redirect()->route('login')->withErrors(['email' => $exception->getMessage()]);
        }

        // The MergeGuestCart listener runs on this login, so a guest cart is kept.
        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        if (! $user->hasCompletedProfile()) {
            return redirect()->route('account.complete-profile')
                ->with('toast', $created ? "Welcome, {$user->first_name}! One more step to finish your account." : 'Please add the missing details to your account.');
        }

        return redirect()->intended(route('account.dashboard'))->with('toast', "Signed in with Google. Welcome back, {$user->firstNameOrName()}.");
    }
}
