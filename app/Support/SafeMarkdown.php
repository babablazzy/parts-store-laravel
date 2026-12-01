<?php

namespace App\Support;

use Illuminate\Support\Str;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;

/**
 * Renders admin-written Markdown (pages and blog posts) to HTML safely: raw
 * HTML is escaped, javascript:/data: links are dropped, and external links
 * open in a new tab with rel="noopener noreferrer". This is the stored-XSS
 * defence for CMS content, so never echo CMS bodies any other way.
 */
class SafeMarkdown
{
    public static function render(?string $markdown): string
    {
        if (blank($markdown)) {
            return '';
        }

        $html = (string) Str::markdown($markdown, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
            'external_link' => [
                'internal_hosts' => [parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost'],
                'open_in_new_window' => true,
                'noopener' => 'external',
                'noreferrer' => 'external',
            ],
        ], [new ExternalLinkExtension]);

        // Images below the fold should not block the first paint.
        return (string) preg_replace('/<img(?![^>]*\bloading=)/', '<img loading="lazy" decoding="async"', $html);
    }

    /**
     * Estimated reading time in whole minutes (about 200 words a minute).
     */
    public static function readingMinutes(?string $markdown): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $markdown)) / 200));
    }
}
