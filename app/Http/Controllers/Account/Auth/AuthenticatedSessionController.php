<?php

namespace App\Http\Controllers\Account\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\LoginRequest;
use App\Services\AuditLogger;
use App\Support\ReturnUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * The one sign-in page for everyone. The admin goes to the admin dashboard
 * (or the admin page they were trying to open); customers go to their
 * account (or the page they came from).
 */
class AuthenticatedSessionController extends Controller
{
    public function create(Request $request): View
    {
        ReturnUrl::remember($request);

        return view('account.auth.login');
    }

    public function store(LoginRequest $request, AuditLogger $audit): RedirectResponse
    {
        // Any guest cart is merged into the account by the MergeGuestCart listener.
        $request->authenticate();
        $request->session()->regenerate();

        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();
        $intended = (string) $request->session()->pull('url.intended', '');
        $isAdminUrl = $this->isAdminUrl($intended);

        if ($user->isAdmin()) {
            $audit->log('auth.login', $user, "{$user->name} signed in.");

            return redirect()->to($isAdminUrl ? $intended : route('admin.dashboard'))->with('toast', 'Welcome back, '.$user->firstNameOrName().'.');
        }

        // Customers are never sent on to an admin address.
        return redirect()->to($intended !== '' && ! $isAdminUrl ? $intended : route('account.dashboard'))
            ->with('toast', 'Welcome back, '.$user->firstNameOrName().'.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('toast', 'You have been signed out.');
    }

    private function isAdminUrl(string $url): bool
    {
        $path = '/'.ltrim((string) parse_url($url, PHP_URL_PATH), '/');

        return $url !== '' && ($path === '/admin' || str_starts_with($path, '/admin/'));
    }
}
