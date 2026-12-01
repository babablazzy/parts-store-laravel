<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Wraps occurrences of a search term in <mark>, escaping everything else.
 *
 * Matching runs on the raw text and each piece is escaped separately, so a
 * term can never split an HTML entity or inject markup.
 */
class Highlighter
{
    public static function highlight(string $text, ?string $term): HtmlString
    {
        $term = trim((string) $term);

        if (mb_strlen($term) < 2) {
            return new HtmlString(e($text));
        }

        $parts = preg_split('/('.preg_quote($term, '/').')/iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($parts === false) {
            return new HtmlString(e($text));
        }

        $html = '';
        foreach ($parts as $index => $part) {
            $html .= $index % 2 === 1
                ? '<mark class="rounded-sm bg-brand-100 px-0.5 text-ink-900">'.e($part).'</mark>'
                : e($part);
        }

        return new HtmlString($html);
    }
}
