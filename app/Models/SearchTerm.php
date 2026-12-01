<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Aggregated storefront searches, used to spot catalogue gaps. Holds no personal data.
 */
#[Fillable(['term', 'searches', 'zero_result_searches', 'last_result_count', 'last_searched_at'])]
class SearchTerm extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['last_searched_at' => 'datetime'];
    }
}
