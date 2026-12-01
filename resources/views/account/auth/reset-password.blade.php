<x-layouts.auth title="Choose a new password" description="Pick something you haven’t used here before.">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5" novalidate>
        @csrf
        <x-auth.honeypot />
        <input type="hidden" name="token" value="{{ $token }}">
        <x-ui.input name="email" type="email" label="Email address" :value="$email" autocomplete="username" inputmode="email" autocapitalize="off" required />
        <x-auth.password-input label="New password" autocomplete="new-password" meter hint="At least 8 characters with upper and lower case letters and a number." />
        <x-auth.password-input name="password_confirmation" label="Confirm new password" autocomplete="new-password" />
        <x-ui.button type="submit" class="w-full" size="lg">Reset password</x-ui.button>
    </form>
</x-layouts.auth>
