<?php

namespace App\Rules;

use Illuminate\Validation\Rules\Password;

/**
 * The single password policy for customers: at least 8 characters with
 * letters (upper and lower case) and numbers. In production, passwords
 * found in public data breaches are also refused (Have I Been Pwned,
 * k-anonymity: only the first 5 characters of a SHA-1 hash are sent).
 */
class PasswordPolicy
{
    public static function rules(): Password
    {
        $rule = Password::min(8)->max(255)->letters()->mixedCase()->numbers();

        return app()->isProduction() ? $rule->uncompromised() : $rule;
    }
}
