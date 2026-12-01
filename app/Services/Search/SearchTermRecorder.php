<?php

namespace App\Services\Search;

use App\Models\SearchTerm;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Counts storefront searches per term. Terms that look like personal data
 * (emails, phone numbers) are not stored.
 */
class SearchTermRecorder
{
    public function record(?string $search, int $resultCount): void
    {
        $term = mb_strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $search)));

        if (mb_strlen($term) < 2 || mb_strlen($term) > 100 || str_contains($term, '@') || preg_match('/^\+?[\d\s\-()]{9,}$/', $term)) {
            return;
        }

        $values = ['last_result_count' => $resultCount, 'last_searched_at' => now()];

        try {
            $row = SearchTerm::query()->firstOrCreate(['term' => $term], $values + ['searches' => 0, 'zero_result_searches' => 0]);
        } catch (UniqueConstraintViolationException) {
            $row = SearchTerm::query()->where('term', $term)->firstOrFail();
        }

        $row->increment('searches', 1, $resultCount === 0
            ? $values + ['zero_result_searches' => $row->zero_result_searches + 1]
            : $values);
    }
}
