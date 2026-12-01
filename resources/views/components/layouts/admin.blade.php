{{--
    Admin dashboard shell. $adminNavigation comes from App\View\Composers\AdminNavigationComposer
    and only contains sections the signed-in user is allowed to use.
--}}
@props(['title', 'subtitle' => null, 'breadcrumbs' => []])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-surface">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | Admin | {{ config('store.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-surface font-sans" x-data="{ sidebarOpen: false }" x-effect="document.body.classList.toggle('overflow-hidden', sidebarOpen)">
    <div class="flex min-h-full">
        <aside class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-line bg-white transition-transform duration-200 lg:translate-x-0"
            :class="sidebarOpen && '!translate-x-0'" aria-label="Admin navigation">
            <div class="flex h-16 items-center justify-between border-b border-line px-5">
                <x-store.logo />
                <button type="button" x-on:click="sidebarOpen = false" class="rounded-md p-2 text-ink-800 hover:bg-surface lg:hidden">
                    <span class="sr-only">Close sidebar</span><x-icon name="x" class="size-5" />
                </button>
            </div>
            <p class="px-5 pt-4 pb-2 text-xs font-medium text-muted">Store admin</p>
            <nav class="flex-1 space-y-0.5 overflow-y-auto px-3">
                @foreach ($adminNavigation as $item)
                    <a href="{{ $item['url'] }}" @class([
                        'group flex items-center gap-3 rounded-md px-3 py-2 text-sm transition-colors',
                        'bg-brand-50 font-semibold text-brand-800' => $item['active'],
                        'text-ink-800 hover:bg-surface hover:text-ink-900' => ! $item['active'],
                    ]) @if ($item['active']) aria-current="page" @endif>
                        <x-icon :name="$item['icon']" @class(['size-5', 'text-brand-700' => $item['active'], 'text-muted' => ! $item['active']]) />
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
            <div class="border-t border-line p-3">
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="flex items-center gap-2 rounded-md px-3 py-2 text-sm text-ink-800 hover:bg-surface">
                    <x-icon name="grid" class="size-4" /> View storefront
                </a>
            </div>
        </aside>

        <div x-show="sidebarOpen" x-cloak x-transition.opacity x-on:click="sidebarOpen = false" class="fixed inset-0 z-40 bg-ink-950/60 lg:hidden"></div>

        <div class="flex min-w-0 flex-1 flex-col lg:pl-64">
            <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-line bg-white px-4 sm:px-6 lg:px-8">
                <button type="button" x-on:click="sidebarOpen = true" class="-ml-1 flex size-10 items-center justify-center rounded-md text-ink-800 hover:bg-surface lg:hidden">
                    <span class="sr-only">Open sidebar</span><x-icon name="menu" class="size-5" />
                </button>

                <div class="min-w-0 flex-1">
                    @if ($breadcrumbs !== [])
                        <nav aria-label="Breadcrumb" class="hidden text-xs text-muted sm:block">
                            @foreach ($breadcrumbs as $crumb)
                                @isset($crumb['url'])<a href="{{ $crumb['url'] }}" class="hover:text-brand-700">{{ $crumb['label'] }}</a>@else<span>{{ $crumb['label'] }}</span>@endisset
                                @unless ($loop->last)<span class="mx-1 text-muted">/</span>@endunless
                            @endforeach
                        </nav>
                    @endif
                    <p class="truncate text-sm font-semibold text-ink-900 sm:text-base">{{ $title }}</p>
                </div>

                <x-ui.dropdown align="right" width="w-60">
                    <x-slot:trigger>
                        <button type="button" class="flex items-center gap-2 rounded-md p-1 pr-2 hover:bg-surface">
                            <span class="flex size-8 items-center justify-center rounded-md border border-line bg-surface font-semibold text-ink-700">{{ str(auth()->user()->name)->substr(0, 1)->upper() }}</span>
                            <span class="hidden text-left sm:block">
                                <span class="block text-sm leading-tight font-semibold text-ink-900">{{ auth()->user()->name }}</span>
                                <span class="block text-xs leading-tight text-muted">{{ auth()->user()->role->label() }}</span>
                            </span>
                            <x-icon name="chevron-down" class="size-4 text-muted" />
                        </button>
                    </x-slot:trigger>
                    <div class="px-3 py-2 text-xs text-muted">Signed in as<br><span class="font-medium text-ink-900">{{ auth()->user()->email }}</span></div>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-red-600 hover:bg-red-50">
                            <x-icon name="arrow-path" class="size-4" /> Sign out
                        </button>
                    </form>
                </x-ui.dropdown>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ $title }}</h1>
                        @if ($subtitle)
                            <p class="mt-1 text-sm text-muted">{{ $subtitle }}</p>
                        @endif
                    </div>
                    @isset($actions)
                        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
                    @endisset
                </div>

                @if ($errors->any() && ! ($hideErrorSummary ?? false))
                    <x-ui.alert type="error" title="Please fix the highlighted problems" class="mb-6">
                        <ul class="list-disc space-y-0.5 pl-4">
                            @foreach (array_slice($errors->all(), 0, 6) as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-ui.alert>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    <x-ui.toast />
</body>
</html>
