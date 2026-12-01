<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * An old slug that should permanently redirect to its record's current URL.
 */
#[Fillable(['redirectable_type', 'redirectable_id', 'old_slug'])]
class SlugRedirect extends Model
{
    /**
     * @return MorphTo<Model, $this>
     */
    public function redirectable(): MorphTo
    {
        return $this->morphTo();
    }
}
