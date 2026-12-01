<?php

use App\Http\Controllers\Storefront\BlogController;
use App\Http\Controllers\Storefront\BrandController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CategoryController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\CompatibilityController;
use App\Http\Controllers\Storefront\CurrencyController;
use App\Http\Controllers\Storefront\FlutterwaveWebhookController;
use App\Http\Controllers\Storefront\GuestOrderController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\PaymentCallbackController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\ResendWebhookController;
use App\Http\Controllers\Storefront\RobotsController;
use App\Http\Controllers\Storefront\SearchSuggestionController;
use App\Http\Controllers\Storefront\ShopController;
use App\Http\Controllers\Storefront\SitemapController;
use App\Http\Controllers\Storefront\StaticPageController;
use App\Models\Product;
use App\Models\SlugRedirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/shop', ShopController::class)->name('shop');
Route::get('/search/suggestions', SearchSuggestionController::class)->middleware('throttle:search-suggestions')->name('search.suggestions');
Route::get('/category/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('/brand/{brand:slug}', [BrandController::class, 'show'])->name('brands.show');
Route::get('/compatible/{slug}', [CompatibilityController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('compatibility.show');

// An unknown product slug may be an old URL: permanently redirect it to the product's current slug.
Route::get('/product/{product:slug}', [ProductController::class, 'show'])
    ->name('products.show')
    ->missing(function (Request $request) {
        $redirect = SlugRedirect::query()
            ->where('redirectable_type', (new Product)->getMorphClass())
            ->where('old_slug', (string) $request->route('product'))
            ->first();

        $product = $redirect ? Product::query()->published()->find($redirect->redirectable_id) : null;

        abort_if($product === null, 404);

        return redirect()->route('products.show', $product, 301);
    });

Route::post('/currency', CurrencyController::class)->middleware('throttle:cart')->name('currency.update');

// Cart (guests and customers). Operations answer JSON to the Alpine cart UI.
Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
Route::middleware('throttle:cart')->group(function () {
    Route::get('/cart/summary', [CartController::class, 'summary'])->name('cart.summary');
    Route::post('/cart/items', [CartController::class, 'store'])->name('cart.items.store');
    Route::patch('/cart/items/{item}', [CartController::class, 'update'])->name('cart.items.update');
    Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->name('cart.items.destroy');
    Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');
});

// Checkout (guests and customers). Amounts are always recalculated on the server.
Route::middleware('no-store')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
    Route::post('/checkout/quote', [CheckoutController::class, 'quote'])->middleware('throttle:checkout')->name('checkout.quote');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware(['throttle:place-order', 'honeypot'])->name('checkout.store');
});

// Payments: the customer returns here from Flutterwave; Flutterwave also calls the webhook (CSRF-exempt, signature-checked).
Route::get('/payments/flutterwave/callback', PaymentCallbackController::class)->middleware('throttle:checkout')->name('payments.flutterwave.callback');
Route::post('/webhooks/flutterwave', FlutterwaveWebhookController::class)->middleware('throttle:payment-webhooks')->name('webhooks.flutterwave');
Route::post('/webhooks/resend', ResendWebhookController::class)->middleware('throttle:payment-webhooks')->name('webhooks.resend');

// Guest orders: a secret link from the confirmation email, plus a lookup form that emails the link again.
Route::middleware('no-store')->group(function () {
    Route::get('/orders/lookup', [GuestOrderController::class, 'lookup'])->name('orders.lookup');
    Route::post('/orders/lookup', [GuestOrderController::class, 'sendLink'])->middleware(['throttle:order-lookup', 'honeypot'])->name('orders.lookup.send');
    Route::get('/orders/{order}/track/{token}', [GuestOrderController::class, 'show'])->name('orders.track');
    Route::get('/orders/{order}/track/{token}/invoice', [GuestOrderController::class, 'invoice'])->name('orders.track.invoice');
    Route::post('/orders/{order}/track/{token}/pay', [GuestOrderController::class, 'pay'])->middleware('throttle:place-order')->name('orders.track.pay');
    Route::post('/orders/{order}/track/{token}/reorder', [GuestOrderController::class, 'reorder'])->middleware('throttle:cart')->name('orders.track.reorder');
});

// Information pages: text edited in Admin → Pages replaces the built-in templates.
Route::name('pages.')->group(function () {
    foreach (['about', 'contact', 'faq', 'shipping', 'returns', 'privacy', 'terms', 'warranty'] as $slug) {
        Route::get("/{$slug}", [StaticPageController::class, 'builtIn'])->defaults('slug', $slug)->name($slug);
    }
    Route::get('/pages/{slug}', [StaticPageController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('show');
});

// Blog
Route::prefix('blog')->name('blog.')->group(function () {
    Route::get('/', [BlogController::class, 'index'])->name('index');
    Route::get('/category/{category:slug}', [BlogController::class, 'category'])->name('category');
    Route::get('/tag/{tag:slug}', [BlogController::class, 'tag'])->name('tag');
    Route::get('/{post:slug}', [BlogController::class, 'show'])->name('show');
});

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/sitemaps/{section}-{page}.xml', [SitemapController::class, 'section'])->where(['section' => '[a-z]+', 'page' => '[0-9]+'])->name('sitemap.section');
Route::get('/robots.txt', RobotsController::class)->name('robots');
