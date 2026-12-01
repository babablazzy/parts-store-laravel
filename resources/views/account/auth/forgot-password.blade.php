<x-layouts.auth title="Reset your password" description="Enter your account email and we’ll send you a link to choose a new password.">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5" novalidate>
        @csrf
        <x-auth.honeypot />
        <x-ui.input name="email" type="email" label="Email address" autocomplete="email" inputmode="email" autocapitalize="off" spellcheck="false" required autofocus />
        <x-ui.button type="submit" class="w-full" size="lg">Send reset link</x-ui.button>
        <p class="text-center text-xs text-muted">Signed up with Google? You can also use this to add a password to your account.</p>
    </form>

    <x-slot:below>
        <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:text-brand-800">← Back to sign in</a>
    </x-slot:below>
</x-layouts.auth>
