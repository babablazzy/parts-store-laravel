<x-layouts.auth title="Verify your email" :description="'We sent a verification link to '.auth()->user()->email.'. Open it to confirm your address.'">
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <x-ui.button type="submit" class="w-full">Send the link again</x-ui.button>
    </form>

    <x-slot:below>
        <a href="{{ route('account.dashboard') }}" class="font-semibold text-brand-700 hover:text-brand-800">Continue to my account</a>
    </x-slot:below>
</x-layouts.auth>
