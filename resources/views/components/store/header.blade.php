{{-- $navigationCategories is provided by App\View\Composers\StorefrontNavigationComposer. --}}
@php
    $primaryLinks = [
        ['label' => 'About', 'route' => 'pages.about'],
        ['label' => 'Repair guides', 'route' => 'blog.index'],
        ['label' => 'FAQ', 'route' => 'pages.faq'],
        ['label' => 'Shipping', 'route' => 'pages.shipping'],
        ['label' => 'Returns', 'route' => 'pages.returns'],
        ['label' => 'Contact', 'route' => 'pages.contact'],
    ];
    $phone = config('store.contact.phone');
    $iconButton = 'relative inline-flex size-10 items-center justify-center rounded-md text-ink-800 transition-colors hover:bg-surface hover:text-brand-700';
@endphp

<header x-data="{ mobileOpen: false }"
    x-on:open-mobile-menu.window="mobileOpen = true"
    x-effect="document.body.classList.toggle('overflow-hidden', mobileOpen)"
    class="sticky top-0 z-40 border-b border-line bg-white">

    {{-- Utility bar --}}
    <div class="hidden border-b border-line bg-surface text-xs text-muted sm:block">
        <div class="mx-auto flex h-8 max-w-7xl items-center justify-between gap-6 px-4 sm:px-6 lg:px-8">
            <p>Genuine electronics spare parts · Delivery across Nigeria and worldwide</p>
            <div class="flex items-center gap-5">
                @if ($phone)
                    <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="font-medium text-ink-800 hover:text-brand-700">{{ $phone }}</a>
                @endif
                <a href="{{ route('orders.lookup') }}" class="hover:text-ink-900">Track an order</a>
                <a href="{{ route('pages.contact') }}" class="hover:text-ink-900">Help</a>
                <x-store.currency-switcher location="header" />
            </div>
        </div>
    </div>

    {{-- Main bar --}}
    <div class="mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:px-6 lg:gap-8 lg:px-8">
        <button type="button" x-on:click="mobileOpen = ! mobileOpen" class="-ml-2 {{ $iconButton }} lg:hidden"
            aria-controls="mobile-navigation" :aria-expanded="mobileOpen.toString()">
            <span class="sr-only">Open menu</span>
            <x-icon name="menu" class="size-6" />
        </button>

        <x-store.logo class="shrink-0" />

        <x-ui.search-bar input-id="header-search" class="hidden max-w-2xl flex-1 md:block" />

        <nav aria-label="Account" class="ml-auto flex items-center gap-0.5"
            x-data x-init="$store.cart.boot({{ (int) ($cartCount ?? 0) }}, { summary: @js(route('cart.summary')), items: @js(url('/cart/items')), clear: @js(route('cart.clear')) })">
            @auth
                <x-ui.dropdown align="right" width="w-60" class="hidden sm:block">
                    <x-slot:trigger>
                        <button type="button" class="inline-flex h-10 items-center gap-2 rounded-md px-2.5 text-sm font-medium text-ink-800 transition-colors hover:bg-surface">
                            <x-icon name="user" class="size-5" />
                            <span class="hidden xl:inline">{{ auth()->user()->firstNameOrName() }}</span>
                            <x-icon name="chevron-down" class="size-4 text-muted" />
                        </button>
                    </x-slot:trigger>
                    <p class="px-3 py-2 text-xs text-muted">Signed in as<br><span class="font-medium text-ink-900">{{ auth()->user()->email }}</span></p>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="block rounded px-3 py-2 text-sm text-ink-800 hover:bg-surface hover:text-brand-700">Store admin</a>
                    @endif
                    @foreach ([['account.dashboard', 'My account'], ['account.orders.index', 'Orders'], ['account.wishlist', 'Wishlist'], ['account.addresses.index', 'Addresses']] as [$routeName, $label])
                        <a href="{{ route($routeName) }}" class="block rounded px-3 py-2 text-sm text-ink-800 hover:bg-surface hover:text-brand-700">{{ $label }}</a>
                    @endforeach
                    <form method="POST" action="{{ route('logout') }}" class="mt-1 border-t border-line pt-1">
                        @csrf
                        <button type="submit" class="block w-full rounded px-3 py-2 text-left text-sm text-red-600 hover:bg-red-50">Sign out</button>
                    </form>
                </x-ui.dropdown>
            @else
                <a href="{{ route('login') }}" class="hidden h-10 items-center gap-2 rounded-md px-2.5 text-sm font-medium text-ink-800 transition-colors hover:bg-surface hover:text-brand-700 sm:inline-flex">
                    <x-icon name="user" class="size-5" /><span class="hidden xl:inline">Sign in</span><span class="sr-only xl:hidden">Sign in</span>
                </a>
            @endauth
            <a href="{{ route('account.wishlist') }}" class="{{ $iconButton }}">
                <x-icon name="heart" class="size-5" /><span class="sr-only">Wishlist</span>
            </a>
            <button type="button" x-on:click="$store.cart.openDrawer()" data-testid="cart-button"
                class="relative ml-1 inline-flex h-10 items-center gap-2 rounded-md bg-brand-600 px-3 text-sm font-semibold text-white transition-colors hover:bg-brand-700">
                <x-icon name="cart" class="size-5" />
                <span class="hidden xl:inline">Cart</span>
                <span class="sr-only">Cart, <span x-text="$store.cart.count">{{ (int) ($cartCount ?? 0) }}</span> items</span>
                <span x-show="$store.cart.count > 0" @if (! ($cartCount ?? 0)) x-cloak @endif
                    class="flex h-5 min-w-5 items-center justify-center rounded bg-white px-1 text-[11px] font-semibold text-brand-700 tabular-nums"
                    x-text="$store.cart.count > 99 ? '99+' : $store.cart.count" aria-hidden="true">{{ (int) ($cartCount ?? 0) }}</span>
            </button>
        </nav>
    </div>

    {{-- Mobile search --}}
    <div class="px-4 pb-3 md:hidden">
        <x-ui.search-bar input-id="mobile-search" />
    </div>

    {{-- Desktop category navigation --}}
    <nav aria-label="Main" class="hidden border-t border-line lg:block">
        <div class="mx-auto flex h-11 max-w-7xl items-stretch gap-1 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('shop') }}" @class([
                'inline-flex items-center border-b-2 px-3 text-sm font-semibold transition-colors',
                'border-brand-600 text-brand-700' => request()->routeIs('shop'),
                'border-transparent text-ink-900 hover:text-brand-700' => ! request()->routeIs('shop'),
            ])>All products</a>

            @foreach ($navigationCategories as $category)
                <x-ui.dropdown width="w-64" class="flex">
                    <x-slot:trigger>
                        <button type="button" class="inline-flex h-full items-center gap-1 border-b-2 border-transparent px-3 text-sm font-medium text-ink-800 transition-colors hover:text-brand-700">
                            {{ $category->name }}
                            <x-icon name="chevron-down" class="size-4 text-muted" />
                        </button>
                    </x-slot:trigger>

                    <a href="{{ route('categories.show', $category) }}" class="block rounded px-3 py-2 text-sm font-semibold text-ink-900 hover:bg-surface hover:text-brand-700">All {{ $category->name }}</a>
                    @if ($category->children->isNotEmpty())
                        <div class="my-1 h-px bg-line"></div>
                        @foreach ($category->children as $child)
                            <a href="{{ route('categories.show', $child) }}" class="block rounded px-3 py-1.5 text-sm text-ink-800 hover:bg-surface hover:text-brand-700">{{ $child->name }}</a>
                        @endforeach
                    @endif
                </x-ui.dropdown>
            @endforeach

            <div class="ml-auto flex items-center gap-1">
                @foreach (collect($primaryLinks)->only([1, 3, 5]) as $link)
                    <a href="{{ route($link['route']) }}" @class([
                        'rounded px-2.5 py-1.5 text-sm transition-colors',
                        'font-semibold text-brand-700' => request()->routeIs($link['route']),
                        'text-muted hover:text-ink-900' => ! request()->routeIs($link['route']),
                    ])>{{ $link['label'] }}</a>
                @endforeach
            </div>
        </div>
    </nav>

    {{-- Mobile navigation drawer --}}
    <div x-show="mobileOpen" x-cloak class="fixed inset-0 z-50 lg:hidden" id="mobile-navigation" role="dialog" aria-modal="true" aria-label="Menu">
        <div x-show="mobileOpen" x-transition.opacity.duration.150ms class="fixed inset-0 bg-ink-950/50" x-on:click="mobileOpen = false"></div>

        <div x-show="mobileOpen" x-on:keydown.escape.window="mobileOpen = false"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
            class="fixed inset-y-0 left-0 flex w-[88%] max-w-sm flex-col overflow-y-auto bg-white shadow-xl">

            <div class="flex h-16 shrink-0 items-center justify-between border-b border-line px-4">
                <x-store.logo />
                <button type="button" x-on:click="mobileOpen = false" class="{{ $iconButton }}">
                    <span class="sr-only">Close menu</span>
                    <x-icon name="x" class="size-5" />
                </button>
            </div>

            <nav aria-label="Mobile" class="flex-1 py-2">
                <a href="{{ route('shop') }}" class="flex items-center justify-between px-4 py-3 text-sm font-semibold text-ink-900 hover:bg-surface">
                    All products <x-icon name="chevron-right" class="size-4 text-muted" />
                </a>

                <p class="mt-3 px-4 pb-1 text-xs font-semibold tracking-wide text-muted uppercase">Categories</p>
                @foreach ($navigationCategories as $category)
                    <div x-data="{ expanded: false }" class="border-b border-line last:border-0">
                        <button type="button" x-on:click="expanded = ! expanded" :aria-expanded="expanded.toString()"
                            class="flex w-full items-center justify-between px-4 py-3 text-left text-sm font-medium text-ink-900 hover:bg-surface">
                            {{ $category->name }}
                            <x-icon name="chevron-down" class="size-4 text-muted transition-transform duration-150" ::class="expanded && 'rotate-180'" />
                        </button>
                        <div x-show="expanded" x-cloak class="pb-2">
                            <a href="{{ route('categories.show', $category) }}" class="block py-2 pr-4 pl-8 text-sm font-medium text-brand-700">All {{ $category->name }}</a>
                            @foreach ($category->children as $child)
                                <a href="{{ route('categories.show', $child) }}" class="block py-2 pr-4 pl-8 text-sm text-ink-800 hover:text-brand-700">{{ $child->name }}</a>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <p class="mt-4 px-4 pb-1 text-xs font-semibold tracking-wide text-muted uppercase">Help and information</p>
                @foreach ($primaryLinks as $link)
                    <a href="{{ route($link['route']) }}" class="block px-4 py-2.5 text-sm text-ink-800 hover:bg-surface">{{ $link['label'] }}</a>
                @endforeach
                <a href="{{ route('orders.lookup') }}" class="block px-4 py-2.5 text-sm text-ink-800 hover:bg-surface">Track an order</a>
                <div class="px-4 py-3"><x-store.currency-switcher location="drawer" /></div>
            </nav>

            <div class="shrink-0 border-t border-line p-4">
                @auth
                    <div class="grid grid-cols-2 gap-2">
                        <x-ui.button :href="route('account.dashboard')" variant="secondary">My account</x-ui.button>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-ui.button type="submit" variant="ghost" class="w-full text-red-600">Sign out</x-ui.button>
                        </form>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-2">
                        <x-ui.button :href="route('login')">Sign in</x-ui.button>
                        <x-ui.button :href="route('register')" variant="secondary">Create account</x-ui.button>
                    </div>
                @endauth
                @if ($phone)
                    <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="mt-3 block text-center text-sm text-muted">Need help? <span class="font-medium text-ink-900">{{ $phone }}</span></a>
                @endif
            </div>
        </div>
    </div>
</header>
