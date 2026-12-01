<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A person's name: letters from any alphabet, combining marks, spaces,
 * apostrophes, dots and hyphens. Rejects markup and control characters.
 */
class PersonName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match("/^[\pL\pM][\pL\pM' .\-]*$/u", $value)) {
            $fail('The :attribute may only contain letters, spaces, apostrophes, dots and hyphens.');
        }
    }
}
