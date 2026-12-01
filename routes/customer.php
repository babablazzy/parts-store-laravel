<?php

use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Account\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Account\Auth\EmailVerificationController;
use App\Http\Controllers\Account\Auth\GoogleAuthController;
use App\Http\Controllers\Account\Auth\PasswordResetController;
use App\Http\Controllers\Account\Auth\RegisteredUserController;
use App\Http\Controllers\Account\CompleteProfileController;
use App\Http\Controllers\Account\DashboardController;
use App\Http\Controllers\Account\OrderController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\SecurityController;
use App\Http\Controllers\Account\SupportController;
use App\Http\Controllers\Account\WishlistController;
use App\Http\Controllers\Account\WishlistItemController;
use App\Http\Controllers\Auth\HumanVerificationController;
use App\Http\Controllers\Support\ConversationMessageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer Routes
|--------------------------------------------------------------------------
|
| Customer sign-in and the /account area. Staff use /admin; signing in here
| never grants admin access.
|
| Every sign-in page is protected by:
|  - "human":     Cloudflare Turnstile check (production only)
|  - "no-store":  never cached by browsers or proxies
|  - "honeypot":  rejects bot-filled hidden fields
|  - throttling on every POST
|
*/

// The single security-check page in front of all sign-in pages.
Route::middleware('no-store')->group(function () {
    Route::get('verify-human', [HumanVerificationController::class, 'show'])->name('human.show');
    Route::post('verify-human', [HumanVerificationController::class, 'verify'])->middleware('throttle:10,1')->name('human.verify');
});

Route::middleware(['guest', 'human', 'no-store', 'honeypot'])->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1');

    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1');

    Route::get('forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');

    Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])->middleware('throttle:10,1')->name('auth.google.redirect');
});

// Google returns here with a one-time code; the OAuth state check protects this route.
Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])
    ->middleware(['guest', 'no-store', 'throttle:10,1'])
    ->name('auth.google.callback');

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::middleware('no-store')->group(function () {
        Route::get('account/complete-profile', [CompleteProfileController::class, 'edit'])->name('account.complete-profile');
        Route::put('account/complete-profile', [CompleteProfileController::class, 'update'])->middleware('throttle:10,1')->name('account.complete-profile.update');
    });

    // Support chat data (customers and staff); ConversationPolicy decides who may see each conversation.
    Route::prefix('support')->name('support.')->middleware('no-store')->group(function () {
        Route::get('conversations/{conversation}/messages', [ConversationMessageController::class, 'index'])->middleware('throttle:chat-read')->name('messages.index');
        Route::post('conversations/{conversation}/messages', [ConversationMessageController::class, 'store'])->middleware('throttle:chat')->name('messages.store');
        Route::post('conversations/{conversation}/read', [ConversationMessageController::class, 'read'])->middleware('throttle:chat-read')->name('messages.read');
        Route::get('attachments/{attachment}', [ConversationMessageController::class, 'attachment'])->name('attachments.show');
    });

    Route::get('email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('email/verification-notification', [EmailVerificationController::class, 'send'])->middleware('throttle:6,1')->name('verification.send');

    Route::middleware('profile.complete')->group(function () {
        // Saving to a wishlist from product pages (guests receive 401 and a sign-in prompt).
        Route::post('wishlist/toggle', [WishlistItemController::class, 'toggle'])->middleware('throttle:60,1')->name('wishlist.toggle');

        Route::prefix('account')->name('account.')->middleware('no-store')->group(function () {
            Route::get('/', DashboardController::class)->name('dashboard');

            Route::get('profile', [ProfileController::class, 'edit'])->name('profile');
            // Changing the email sends a confirmation message, so this is throttled like the other mail-sending routes.
            Route::put('profile', [ProfileController::class, 'update'])->middleware('throttle:6,1')->name('profile.update');
            Route::delete('profile/pending-email', [ProfileController::class, 'cancelEmailChange'])->middleware('throttle:6,1')->name('profile.cancel-email');
            Route::get('email/confirm/{user}/{hash}', [ProfileController::class, 'confirmEmail'])->middleware(['signed', 'throttle:6,1'])->name('email.confirm');

            Route::get('security', [SecurityController::class, 'edit'])->name('security');
            Route::put('security/password', [SecurityController::class, 'updatePassword'])->middleware('throttle:6,1')->name('security.password');

            Route::middleware('throttle:60,1')->group(function () {
                Route::patch('addresses/{address}/default', [AddressController::class, 'makeDefault'])->name('addresses.default');
                Route::resource('addresses', AddressController::class)->except('show');
            });

            Route::get('support', [SupportController::class, 'index'])->name('support');
            Route::post('support', [SupportController::class, 'store'])->middleware('throttle:chat')->name('support.store');

            Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
            Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
            Route::post('orders/{order}/pay', [OrderController::class, 'pay'])->middleware('throttle:place-order')->name('orders.pay');
            Route::post('orders/{order}/reorder', [OrderController::class, 'reorder'])->middleware('throttle:cart')->name('orders.reorder');

            Route::get('wishlist', [WishlistController::class, 'show'])->name('wishlist');
            Route::get('wishlists/{wishlist}', [WishlistController::class, 'show'])->name('wishlists.show');
            Route::middleware('throttle:60,1')->group(function () {
                Route::post('wishlists', [WishlistController::class, 'store'])->name('wishlists.store');
                Route::patch('wishlists/{wishlist}', [WishlistController::class, 'update'])->name('wishlists.update');
                Route::delete('wishlists/{wishlist}', [WishlistController::class, 'destroy'])->name('wishlists.destroy');
                Route::delete('wishlist-items/{item}', [WishlistItemController::class, 'destroy'])->name('wishlist-items.destroy');
                Route::post('wishlist-items/{item}/move-to-cart', [WishlistItemController::class, 'moveToCart'])->name('wishlist-items.move-to-cart');
            });
        });
    });
});
