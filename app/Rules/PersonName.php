<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A person's name: letters (with accents), spaces, apostrophes, hyphens and dots only,
 * with at least two letters. Rejects values such as "123", "@@@" or "a".
 */
class PersonName implements ValidationRule
{
    /**
     * @param  Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || trim((string) $value) === '') {
            return;
        }

        $value = (string) $value;

        if (preg_match("/^[\pL\pM\s'.\-]+$/u", $value) !== 1 || preg_match_all('/\pL/u', $value) < 2) {
            $fail('O campo :attribute deve conter apenas letras.');
        }
    }
}
