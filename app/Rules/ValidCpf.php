<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidCpf implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $cpf = is_string($value) || is_int($value) ? preg_replace('/\D/', '', (string) $value) : null;

        if (! is_string($cpf) || ! $this->isValid($cpf)) {
            $fail('O campo :attribute não é um CPF válido.');
        }
    }

    private function isValid(string $cpf): bool
    {
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf) === 1) {
            return false;
        }

        for ($position = 9; $position <= 10; $position++) {
            $sum = 0;

            for ($index = 0; $index < $position; $index++) {
                $sum += (int) $cpf[$index] * (($position + 1) - $index);
            }

            $checkDigit = (($sum * 10) % 11) % 10;

            if ($checkDigit !== (int) $cpf[$position]) {
                return false;
            }
        }

        return true;
    }
}
