<x-layouts.auth title="Finish setting up your account" :description="'Signed in as '.$user->email.'. We need a phone number and country for deliveries.'">
    <div class="mb-6 flex items-center gap-3 rounded-2xl bg-surface p-3 ring-1 ring-line">
        @if ($user->avatar_url)
            <img src="{{ $user->avatar_url }}" alt="" class="size-11 rounded-full object-cover" referrerpolicy="no-referrer">
        @else
            <span class="flex size-11 items-center justify-center rounded-md border border-line bg-surface font-semibold text-ink-700">{{ str($user->firstNameOrName())->substr(0, 1)->upper() }}</span>
        @endif
        <div class="min-w-0">
            <p class="truncate font-semibold text-ink-900">{{ $user->name }}</p>
            <p class="flex items-center gap-1 text-xs text-emerald-700"><x-icon name="check-circle" class="size-3.5" /> Email verified{{ $user->google_id ? ' by Google' : '' }}</p>
        </div>
    </div>

    <ol class="mb-6 flex items-center gap-2 text-xs font-semibold" aria-label="Progress">
        <li class="flex items-center gap-1.5 text-emerald-700"><span class="flex size-6 items-center justify-center rounded-full bg-emerald-100"><x-icon name="check" class="size-3.5" /></span> Account</li>
        <li class="h-px flex-1 bg-slate-200" aria-hidden="true"></li>
        <li class="flex items-center gap-1.5 text-brand-700" aria-current="step"><span class="flex size-6 items-center justify-center rounded-full bg-brand-600 text-white">2</span> Contact details</li>
    </ol>

    <form method="POST" action="{{ route('account.complete-profile.update') }}" class="space-y-5" novalidate>
        @csrf @method('PUT')
        <x-ui.select name="country_code" label="Country" :options="config('countries.list')" :selected="old('country_code', $user->country_code ?? config('countries.default'))" autocomplete="country" />
        <x-ui.input name="phone" type="tel" label="Phone number" :value="$user->phone" autocomplete="tel" inputmode="tel" placeholder="+234 801 234 5678" required autofocus hint="Used for delivery updates. Include the country code if outside Nigeria." />
        <x-ui.button type="submit" class="w-full" size="lg">Continue</x-ui.button>
    </form>

    <x-slot:below>
        Not you?
        <form method="POST" action="{{ route('logout') }}" class="inline">@csrf<button type="submit" class="font-semibold text-brand-700 hover:text-brand-800">Sign out</button></form>
    </x-slot:below>
</x-layouts.auth>
