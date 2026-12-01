<x-layouts.account title="Account security" :breadcrumbs="[['label' => 'Security']]">
    <x-admin.form-section :title="$user->hasPassword() ? 'Change password' : 'Set a password'" icon="shield-check"
        :description="$user->hasPassword()
            ? 'Use at least 8 characters with upper and lower case letters and a number.'
            : 'You signed up with Google. Add a password if you also want to sign in with your email.'">
        <form method="POST" action="{{ route('account.security.password') }}" class="max-w-md space-y-5" novalidate>
            @csrf @method('PUT')
            @if ($user->hasPassword())
                <x-auth.password-input name="current_password" label="Current password" autocomplete="current-password" error-bag="password" />
            @endif
            <x-auth.password-input label="New password" autocomplete="new-password" meter error-bag="password" />
            <x-auth.password-input name="password_confirmation" label="Confirm new password" autocomplete="new-password" error-bag="password" />
            <x-ui.button type="submit">{{ $user->hasPassword() ? 'Update password' : 'Set password' }}</x-ui.button>
        </form>
    </x-admin.form-section>

    <section class="rounded-2xl border border-line bg-white p-5 text-sm shadow-card">
        <h2 class="font-semibold">Sign-in methods</h2>
        <ul class="mt-3 space-y-2">
            <li class="flex items-center justify-between gap-3 rounded-xl bg-surface p-3 ring-1 ring-line">
                <span class="flex items-center gap-2"><x-icon name="mail" class="size-4 text-brand-600" /> Email and password</span>
                <x-ui.badge :color="$user->hasPassword() ? 'green' : 'slate'">{{ $user->hasPassword() ? 'On' : 'Not set' }}</x-ui.badge>
            </li>
            <li class="flex items-center justify-between gap-3 rounded-xl bg-surface p-3 ring-1 ring-line">
                <span class="flex items-center gap-2"><x-icon name="user" class="size-4 text-brand-600" /> Google</span>
                <x-ui.badge :color="$user->google_id ? 'green' : 'slate'">{{ $user->google_id ? 'Connected' : 'Not connected' }}</x-ui.badge>
            </li>
        </ul>
        <p class="mt-3 text-muted">Last sign-in: {{ $user->last_login_at?->format('j M Y, H:i') ?? 'not recorded yet' }}.</p>
    </section>
</x-layouts.account>
