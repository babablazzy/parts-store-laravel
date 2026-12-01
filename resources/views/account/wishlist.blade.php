<x-layouts.account title="Wishlist" :breadcrumbs="[['label' => 'Wishlist']]">
    @error('wishlist')<x-ui.alert type="error">{{ $message }}</x-ui.alert>@enderror
    @error('quantity')<x-ui.alert type="error">{{ $message }}</x-ui.alert>@enderror

    {{-- Wishlist switcher and management --}}
    <div class="flex flex-wrap items-center gap-2" x-data="{ creating: false, renaming: false }">
        @foreach ($wishlists as $list)
            <a href="{{ $list->is_default ? route('account.wishlist') : route('account.wishlists.show', $list) }}" @class([
                'inline-flex items-center gap-2 rounded-md border px-3 py-1.5 text-sm transition-colors',
                'border-brand-600 bg-brand-50 font-medium text-brand-800' => $list->is($wishlist),
                'border-line bg-white text-ink-800 hover:border-ink-700/30' => ! $list->is($wishlist),
            ])>
                {{ $list->name }} <span class="text-xs opacity-75">{{ $list->items_count }}</span>
            </a>
        @endforeach
        <button type="button" x-on:click="creating = ! creating" class="inline-flex items-center gap-1 rounded-md px-3 py-1.5 text-sm font-medium text-brand-700 hover:bg-surface">
            <x-icon name="plus" class="size-4" /> New list
        </button>

        <form method="POST" action="{{ route('account.wishlists.store') }}" x-show="creating" x-cloak class="flex w-full gap-2 sm:w-auto">
            @csrf
            <label for="new-wishlist" class="sr-only">Wishlist name</label>
            <input id="new-wishlist" name="name" type="text" maxlength="80" required placeholder="e.g. Workshop stock" class="h-9 min-w-0 flex-1 rounded-xl border border-slate-300 px-3 text-sm focus:border-brand-500 focus:outline-none">
            <x-ui.button type="submit" size="sm">Create</x-ui.button>
        </form>
    </div>

    <section class="rounded-2xl border border-line bg-white shadow-card" aria-labelledby="wishlist-title" x-data="{ renaming: false }">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
            <div x-show="! renaming">
                <h2 id="wishlist-title" class="font-semibold">{{ $wishlist->name }}</h2>
                <p class="text-xs text-muted">{{ $items->count() }} {{ str('item')->plural($items->count()) }} · {{ $wishlist->is_default ? 'Default list' : 'Private list' }}</p>
            </div>
            <form method="POST" action="{{ route('account.wishlists.update', $wishlist) }}" x-show="renaming" x-cloak class="flex gap-2">
                @csrf @method('PATCH')
                <label for="rename-wishlist" class="sr-only">New name</label>
                <input id="rename-wishlist" name="name" value="{{ $wishlist->name }}" maxlength="80" required class="h-9 rounded-xl border border-slate-300 px-3 text-sm focus:border-brand-500 focus:outline-none">
                <x-ui.button type="submit" size="sm">Save</x-ui.button>
            </form>
            <div class="flex items-center gap-3 text-sm">
                <button type="button" x-on:click="renaming = ! renaming" class="font-semibold text-muted hover:text-ink-900" x-text="renaming ? 'Cancel' : 'Rename'">Rename</button>
                @unless ($wishlist->is_default)
                    <form method="POST" action="{{ route('account.wishlists.destroy', $wishlist) }}" x-data x-on:submit="if (! confirm('Delete this wishlist and its items?')) $event.preventDefault()">
                        @csrf @method('DELETE')
                        <button type="submit" class="font-semibold text-red-600 hover:text-red-700">Delete list</button>
                    </form>
                @endunless
            </div>
        </header>

        <div class="p-5">
            @if ($items->isEmpty())
                <x-ui.empty-state icon="heart" title="This wishlist is empty" description="Tap “Add to wishlist” on any product page to save it here.">
                    <x-ui.button :href="route('shop')">Browse products</x-ui.button>
                </x-ui.empty-state>
            @else
                <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($items as $item)
                        @php($product = $item->product)
                        <li class="flex flex-col overflow-hidden rounded-2xl border border-line bg-white">
                            <a href="{{ route('products.show', $product) }}" class="relative block aspect-[4/3] border-b border-line bg-white">
                                @if ($product->primaryImage)
                                    <img src="{{ $product->primaryImage->src('card') }}" alt="{{ $product->primaryImage->alt_text ?? $product->name }}" class="size-full object-contain p-3" loading="lazy">
                                @endif
                                @unless ($product->isPublished())
                                    <span class="absolute inset-x-3 top-3"><x-ui.badge color="slate">No longer sold</x-ui.badge></span>
                                @endunless
                            </a>
                            <div class="flex flex-1 flex-col gap-1.5 p-4">
                                <a href="{{ route('products.show', $product) }}" class="line-clamp-2 text-sm font-semibold text-ink-900 hover:text-brand-700">{{ $product->name }}</a>
                                <p class="font-mono text-[11px] text-muted">SKU {{ $product->sku }}</p>
                                <div class="mt-auto flex items-end justify-between gap-2 pt-2">
                                    <x-store.price :product="$product" size="sm" class="text-brand-900" />
                                    <x-store.stock-status :product="$product" class="text-xs" />
                                </div>
                                <div class="mt-3 flex gap-2">
                                    @if ($product->isPublished() && $product->stockStatus()->isPurchasable())
                                        <form method="POST" action="{{ route('account.wishlist-items.move-to-cart', $item) }}" class="flex-1">
                                            @csrf
                                            <x-ui.button type="submit" variant="accent" size="sm" icon="cart" class="w-full">Move to cart</x-ui.button>
                                        </form>
                                    @else
                                        <x-ui.button size="sm" variant="secondary" class="flex-1" disabled>Unavailable</x-ui.button>
                                    @endif
                                    <form method="POST" action="{{ route('account.wishlist-items.destroy', $item) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="flex h-9 items-center rounded-lg px-3 text-sm font-semibold text-red-600 ring-1 ring-red-100 hover:bg-red-50" aria-label="Remove {{ $product->name }} from wishlist">Remove</button>
                                    </form>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>
</x-layouts.account>
