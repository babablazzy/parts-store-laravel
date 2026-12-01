{{-- Customer account area: sidebar on desktop, scrolling tabs on mobile. --}}
@props(['title', 'description' => null, 'breadcrumbs' => []])

@php
    $user = auth()->user();
    $navigation = [
        ['label' => 'Overview', 'route' => 'account.dashboard', 'pattern' => 'account.dashboard', 'icon' => 'grid'],
        ['label' => 'Orders', 'route' => 'account.orders.index', 'pattern' => 'account.orders.*', 'icon' => 'cube'],
        ['label' => 'Support chat', 'route' => 'account.support', 'pattern' => 'account.support*', 'icon' => 'chat'],
        ['label' => 'Wishlist', 'route' => 'account.wishlist', 'pattern' => 'account.wishlist*', 'icon' => 'heart'],
        ['label' => 'Cart', 'route' => 'cart.show', 'pattern' => 'cart.*', 'icon' => 'cart'],
        ['label' => 'Addresses', 'route' => 'account.addresses.index', 'pattern' => 'account.addresses.*', 'icon' => 'map-pin'],
        ['label' => 'Profile', 'route' => 'account.profile', 'pattern' => 'account.profile*', 'icon' => 'user'],
        ['label' => 'Security', 'route' => 'account.security', 'pattern' => 'account.security*', 'icon' => 'shield-check'],
    ];
@endphp

<x-layouts.store :title="$title" :description="$description ?? 'Manage your '.config('store.name').' account.'" robots="noindex, nofollow">
    <div class="border-b border-line bg-white">
        <div class="mx-auto max-w-7xl px-4 pt-4 pb-5 sm:px-6 lg:px-8">
            <x-ui.breadcrumbs :items="[['label' => 'My account', 'url' => route('account.dashboard')], ...$breadcrumbs]" />
            <h1 class="mt-3 text-2xl font-semibold tracking-tight text-ink-900">{{ $title }}</h1>
        </div>
    </div>

    <div class="bg-surface">
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[15rem_1fr] lg:gap-8 lg:px-8 lg:py-10">
            <nav aria-label="Account" class="min-w-0">
                <div class="mb-4 hidden items-center gap-3 border-b border-line pb-4 lg:flex">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-md border border-line bg-white font-semibold text-ink-800">{{ str($user->firstNameOrName())->substr(0, 1)->upper() }}</span>
                    <span class="min-w-0">
                        <span class="block truncate font-semibold text-ink-900">{{ $user->name }}</span>
                        <span class="block truncate text-xs text-muted">{{ $user->email }}</span>
                    </span>
                </div>
                <ul class="scrollbar-none -mx-4 flex gap-2 overflow-x-auto px-4 lg:mx-0 lg:flex-col lg:gap-0.5 lg:overflow-visible lg:px-0">
                    @foreach ($navigation as $item)
                        @php($active = request()->routeIs($item['pattern']))
                        <li class="shrink-0">
                            <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif @class([
                                'flex items-center gap-2.5 rounded-md px-3 py-2 text-sm whitespace-nowrap transition-colors',
                                'bg-white font-semibold text-brand-700 ring-1 ring-line lg:shadow-card' => $active,
                                'bg-white text-ink-800 ring-1 ring-line hover:text-brand-700 lg:bg-transparent lg:ring-0 lg:hover:bg-white' => ! $active,
                            ])>
                                <x-icon :name="$item['icon']" class="size-4.5 text-current opacity-70" /> {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                    <li class="hidden lg:block lg:border-t lg:border-line lg:pt-1">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2.5 rounded-md px-3 py-2 text-sm text-red-600 hover:bg-red-50">
                                <x-icon name="arrow-path" class="size-4.5" /> Sign out
                            </button>
                        </form>
                    </li>
                </ul>
            </nav>

            <div class="min-w-0 space-y-6">
                @unless ($user->hasVerifiedEmail())
                    <x-ui.alert type="warning" title="Please verify your email address">
                        We sent a link to {{ $user->email }}.
                        <form method="POST" action="{{ route('verification.send') }}" class="inline">@csrf<button type="submit" class="font-semibold underline">Send it again</button></form>
                    </x-ui.alert>
                @endunless

                {{ $slot }}
            </div>
        </div>
    </div>
</x-layouts.store>
