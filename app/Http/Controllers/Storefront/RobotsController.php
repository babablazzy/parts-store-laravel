<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/**
 * robots.txt. Keeps crawlers out of private and transactional areas, and out
 * of sorted, filtered and searched listings, while leaving products, CSS,
 * JavaScript and images crawlable. Access control never relies on this file.
 * Outside production the whole site is blocked.
 */
class RobotsController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const array PRIVATE_PATHS = [
        '/admin', '/account', '/cart', '/checkout', '/orders/', '/payments/', '/webhooks/', '/support/',
        '/login', '/register', '/forgot-password', '/reset-password', '/email/', '/verify', '/broadcasting/',
    ];

    public function __invoke(): Response
    {
        $lines = app()->isProduction()
            ? [
                'User-agent: *',
                ...array_map(fn (string $path): string => "Disallow: {$path}", self::PRIVATE_PATHS),
                'Disallow: /*?*sort=',
                'Disallow: /*?*q=',
                'Disallow: /*?*min_price=',
                'Disallow: /*?*max_price=',
                'Disallow: /*?*in_stock=',
                'Allow: /build/',
                'Allow: /storage/',
                '',
                'Sitemap: '.route('sitemap'),
            ]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
