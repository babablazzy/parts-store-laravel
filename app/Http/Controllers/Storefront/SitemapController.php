<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\Seo\PublicContentCache;
use App\Services\Seo\SitemapBuilder;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * /sitemap.xml lists every indexable URL while the site is small. Once it
 * passes seo.sitemap_page_size URLs it becomes a sitemap index pointing at
 * /sitemaps/{section}-{page}.xml files. Output is cached until content changes.
 */
class SitemapController extends Controller
{
    public function __construct(private SitemapBuilder $builder) {}

    public function __invoke(): Response
    {
        $xml = Cache::remember(PublicContentCache::key('sitemap.root'), now()->addHour(), function (): string {
            $sections = collect(SitemapBuilder::SECTIONS)->mapWithKeys(fn (string $section): array => [$section => $this->builder->entries($section)]);
            $pageSize = (int) config('seo.sitemap_page_size');

            if ($sections->sum(fn ($entries) => $entries->count()) <= $pageSize) {
                return view('storefront.sitemap.urlset', ['entries' => $sections->flatten(1)])->render();
            }

            $files = $sections->flatMap(fn ($entries, string $section) => collect(range(1, max(1, (int) ceil($entries->count() / $pageSize))))
                ->filter(fn () => $entries->isNotEmpty())
                ->map(fn (int $page): string => route('sitemap.section', ['section' => $section, 'page' => $page])));

            return view('storefront.sitemap.index', ['files' => $files])->render();
        });

        return $this->xml($xml);
    }

    public function section(string $section, int $page): Response
    {
        abort_unless(in_array($section, SitemapBuilder::SECTIONS, true) && $page >= 1, 404);

        $xml = Cache::remember(PublicContentCache::key("sitemap.{$section}.{$page}"), now()->addHour(), function () use ($section, $page): ?string {
            $pageSize = (int) config('seo.sitemap_page_size');
            $entries = $this->builder->entries($section)->forPage($page, $pageSize);

            return $entries->isEmpty() ? null : view('storefront.sitemap.urlset', ['entries' => $entries])->render();
        });

        abort_if($xml === null, 404);

        return $this->xml($xml);
    }

    private function xml(string $xml): Response
    {
        return response($xml)->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
