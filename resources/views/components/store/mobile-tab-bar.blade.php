{{-- Thumb-reachable navigation shown on phones and small tablets. --}}
@php
    $isActive = fn (string $pattern): bool => request()->routeIs($pattern);
    $itemClasses = 'relative flex flex-1 flex-col items-center justify-center gap-0.5 text-[11px] font-medium transition-colors';
    $stateClasses = fn (bool $active): string => $active ? 'text-brand-700' : 'text-muted hover:text-ink-900';
@endphp

<nav aria-label="Quick navigation"
    class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-white pb-[env(safe-area-inset-bottom)] lg:hidden">
    <div class="mx-auto flex h-14 max-w-md items-stretch">
        <a href="{{ route('home') }}" class="{{ $itemClasses }} {{ $stateClasses($isActive('home')) }}" @if ($isActive('home')) aria-current="page" @endif>
            <x-icon name="cube" class="size-5" />
            Home
        </a>
        <a href="{{ route('shop') }}" class="{{ $itemClasses }} {{ $stateClasses($isActive('shop')) }}" @if ($isActive('shop')) aria-current="page" @endif>
            <x-icon name="search" class="size-5" />
            Shop
        </a>
        <button type="button" x-data x-on:click="$dispatch('open-mobile-menu')" class="{{ $itemClasses }} {{ $stateClasses($isActive('categories.*')) }}">
            <x-icon name="grid" class="size-5" />
            Categories
        </button>
        <a href="{{ route('account.wishlist') }}" class="{{ $itemClasses }} {{ $stateClasses($isActive('account.wishlist*')) }}" @if ($isActive('account.wishlist*')) aria-current="page" @endif>
            <x-icon name="heart" class="size-5" />
            Wishlist
        </a>
        <a href="{{ route('cart.show') }}" x-data class="{{ $itemClasses }} {{ $stateClasses($isActive('cart.*')) }}" @if ($isActive('cart.*')) aria-current="page" @endif>
            <span class="relative">
                <x-icon name="cart" class="size-5" />
                <span x-show="$store.cart.count > 0" @if (! ($cartCount ?? 0)) x-cloak @endif
                    class="absolute -top-1.5 -right-2.5 flex h-4 min-w-4 items-center justify-center rounded bg-brand-600 px-1 text-[10px] font-semibold text-white tabular-nums"
                    x-text="$store.cart.count > 99 ? '99+' : $store.cart.count">{{ (int) ($cartCount ?? 0) }}</span>
            </span>
            Cart
        </a>
    </div>
</nav>
