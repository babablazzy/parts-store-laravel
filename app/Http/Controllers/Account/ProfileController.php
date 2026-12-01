<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\ProfileRequest;
use App\Models\User;
use App\Notifications\VerifyPendingEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

/**
 * Profile details. A new email address is stored as "pending" and only
 * replaces the current one after it is confirmed from the new inbox.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $user->fill(['first_name' => $data['first_name'], 'last_name' => $data['last_name'], 'phone' => $data['phone'], 'country_code' => $data['country_code']]);
        $message = 'Your profile has been updated.';

        if ($data['email'] !== $user->email && $data['email'] !== $user->pending_email) {
            $user->pending_email = $data['email'];
            Notification::route('mail', $data['email'])->notify(new VerifyPendingEmail($user->id, $data['email']));
            $message = "Profile saved. We sent a confirmation link to {$data['email']}; your email changes once you open it.";
        }

        $user->save();

        return redirect()->route('account.profile')->with('toast', $message);
    }

    public function confirmEmail(Request $request, User $user, string $hash): RedirectResponse
    {
        abort_unless($request->user()->is($user), 403);

        if ($user->pending_email === null || ! hash_equals(sha1($user->pending_email), $hash)) {
            return redirect()->route('account.profile')->withErrors(['email' => 'This confirmation link is no longer valid.']);
        }

        if (User::query()->where('email', $user->pending_email)->whereKeyNot($user->id)->exists()) {
            $user->forceFill(['pending_email' => null])->save();

            return redirect()->route('account.profile')->withErrors(['email' => 'Another account now uses that email address.']);
        }

        $user->forceFill(['email' => $user->pending_email, 'pending_email' => null, 'email_verified_at' => now()])->save();

        return redirect()->route('account.profile')->with('toast', 'Your new email address is confirmed.');
    }

    public function cancelEmailChange(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['pending_email' => null])->save();

        return back()->with('toast', 'Email change cancelled.');
    }
}
