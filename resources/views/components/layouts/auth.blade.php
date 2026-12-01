{{--
    Sign-in, registration and password pages. Mobile-first: one column on phones,
    a brand panel beside the form on large screens.
--}}
@props(['title', 'description' => null, 'variant' => 'customer'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">
    <title>{{ $title }} | {{ config('store.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-white font-sans">
    <div class="flex min-h-dvh flex-col lg:grid lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)]">
        {{-- Brand panel (large screens) / compact banner (phones) --}}
        <aside class="border-b border-line bg-surface px-5 pt-[max(1rem,env(safe-area-inset-top))] pb-4 lg:flex lg:flex-col lg:justify-between lg:border-r lg:border-b-0 lg:p-12">
            <div class="flex items-center justify-between">
                <x-store.logo />
                <a href="{{ route('home') }}" class="rounded-md px-2.5 py-1.5 text-sm font-medium text-ink-800 hover:bg-white lg:hidden">Back to store</a>
            </div>

            <div class="mt-10 hidden lg:block">
                <p class="text-sm font-medium text-muted">{{ $variant === 'admin' ? 'Staff area' : 'Your account' }}</p>
                <p class="mt-2 max-w-sm text-2xl leading-snug font-semibold text-ink-900">
                    @if ($variant === 'admin')
                        Manage the catalogue, stock and orders.
                    @else
                        Genuine parts, saved carts and faster checkout.
                    @endif
                </p>
                <ul class="mt-6 space-y-3 text-sm text-ink-800">
                    @foreach ($variant === 'admin'
                        ? [['shield-check', 'Every action is recorded in the audit log'], ['bolt', 'Rate-limited sign-in protects staff accounts'], ['cpu', 'Role-based access for each team member']]
                        : [['cart', 'Your cart is saved on every device'], ['heart', 'Wishlists for the parts you need next'], ['map-pin', 'Saved addresses across Nigeria and abroad']] as [$icon, $text])
                        <li class="flex items-center gap-3">
                            <x-icon :name="$icon" class="size-5 shrink-0 text-muted" />
                            {{ $text }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <p class="mt-10 hidden items-center gap-2 text-xs text-muted lg:flex">
                <x-icon name="shield-check" class="size-4" /> Encrypted connection · We never share your details
            </p>
        </aside>

        {{-- Form --}}
        <main class="flex flex-1 flex-col bg-white px-5 pt-7 pb-[max(2rem,env(safe-area-inset-bottom))] sm:px-8 lg:justify-center lg:px-16 xl:px-24">
            <div class="mx-auto w-full max-w-md">
                <h1 class="text-2xl font-semibold tracking-tight text-ink-900">{{ $title }}</h1>
                @if ($description)
                    <p class="mt-1.5 text-sm text-muted">{{ $description }}</p>
                @endif

                @if (session('status'))
                    <x-ui.alert type="success" class="mt-5">{{ session('status') }}</x-ui.alert>
                @endif

                <div class="mt-6">{{ $slot }}</div>

                @isset($below)
                    <div class="mt-8 border-t border-line pt-6 text-center text-sm text-muted">{{ $below }}</div>
                @endisset
            </div>
        </main>
    </div>

    <x-ui.toast />
</body>
</html>
