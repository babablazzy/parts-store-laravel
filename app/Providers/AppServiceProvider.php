<?php

namespace App\Providers;

use App\Contracts\MediaStorage;
use App\Contracts\PaymentGateway;
use App\Contracts\ProductSearch;
use App\Contracts\ShippingRateProvider;
use App\Enums\Permission;
use App\Models\User;
use App\Rules\PasswordPolicy;
use App\Services\Mail\EmailDeliveryLog;
use App\Services\Media\CloudinaryMediaStorage;
use App\Services\Media\LocalMediaStorage;
use App\Services\Payments\FlutterwaveGateway;
use App\Services\Search\DatabaseProductSearch;
use App\Services\Seo\PublicContentCache;
use App\Services\Settings\SettingsStore;
use App\Services\Shipping\ManualShippingCalculator;
use App\Support\Currency;
use App\View\Composers\AdminNavigationComposer;
use App\View\Composers\CartCountComposer;
use App\View\Composers\StorefrontNavigationComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ProductSearch::class, DatabaseProductSearch::class);
        $this->app->bind(ShippingRateProvider::class, ManualShippingCalculator::class);
        $this->app->bind(PaymentGateway::class, fn (): PaymentGateway => new FlutterwaveGateway(config('services.flutterwave')));
        $this->app->singleton(StorefrontNavigationComposer::class);
        $this->app->scoped(CartCountComposer::class);
        $this->app->scoped(Currency::class);
        $this->app->scoped(SettingsStore::class);
        $this->app->singleton(EmailDeliveryLog::class);

        $this->app->bind(MediaStorage::class, function (): MediaStorage {
            $cloudinary = config('services.cloudinary');

            if (filled($cloudinary['cloud_name']) && filled($cloudinary['api_key']) && filled($cloudinary['api_secret'])) {
                return new CloudinaryMediaStorage($cloudinary['cloud_name'], $cloudinary['api_key'], $cloudinary['api_secret'], $cloudinary['folder']);
            }

            return new LocalMediaStorage;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        // Public navigation, sitemap and compatibility caches are cleared when catalogue or CMS content changes.
        PublicContentCache::watch();

        // Admin-saved settings (integrations, shipping origin, contact details) override .env defaults.
        $this->app->make(SettingsStore::class)->applyToConfig();

        Paginator::defaultView('pagination.storefront');

        foreach (Permission::cases() as $permission) {
            Gate::define($permission->value, fn (User $user): bool => $user->hasPermission($permission));
        }

        RateLimiter::for('search-suggestions', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('admin-uploads', fn (Request $request) => Limit::perMinute(30)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('cart', fn (Request $request) => Limit::perMinute(90)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('place-order', fn (Request $request) => [
            Limit::perMinute(6)->by('place:'.($request->user()?->id ?: $request->ip())),
            Limit::perHour(30)->by('place-hour:'.$request->ip()),
        ]);
        RateLimiter::for('order-lookup', fn (Request $request) => [
            Limit::perMinute(5)->by('lookup:'.$request->ip()),
            Limit::perHour(20)->by('lookup-hour:'.$request->ip()),
        ]);
        RateLimiter::for('chat', fn (Request $request) => Limit::perMinute(20)->by('chat:'.($request->user()?->id ?: $request->ip())));
        RateLimiter::for('chat-read', fn (Request $request) => Limit::perMinute(120)->by('chat-read:'.($request->user()?->id ?: $request->ip())));
        RateLimiter::for('payment-webhooks', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));

        Password::defaults(fn () => PasswordPolicy::rules());

        // Email delivery log: records every mail notification and blocks duplicates (returning false cancels a send).
        Event::listen(NotificationSending::class, fn (NotificationSending $event): ?bool => app(EmailDeliveryLog::class)->sending($event->notifiable, $event->notification, $event->channel) ? null : false);
        Event::listen(NotificationSent::class, fn (NotificationSent $event) => app(EmailDeliveryLog::class)->sent($event->notification, $event->channel, $event->response));
        Event::listen(NotificationFailed::class, function (NotificationFailed $event): void {
            if ($event->channel === 'mail') {
                app(EmailDeliveryLog::class)->markFailed($event->notification, 'The mail provider reported a failure.');
            }
        });

        View::composer(
            ['components.store.header', 'components.store.footer'],
            StorefrontNavigationComposer::class,
        );

        View::composer(['components.store.header', 'components.store.mobile-tab-bar'], CartCountComposer::class);

        View::composer('components.layouts.admin', AdminNavigationComposer::class);
    }
}
