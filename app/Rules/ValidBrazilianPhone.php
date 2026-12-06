<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class ValidBrazilianPhone implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return;
        }

        // Só dígitos, espaço, parênteses, traço e ponto: "11987654321abc" não pode virar um telefone válido.
        if ((! is_string($value) && ! is_int($value)) || preg_match('/^[\d\s().\-]+$/', (string) $value) !== 1) {
            $fail('O campo :attribute não é um número de telefone válido.');

            return;
        }

        $phone = preg_replace('/\D/', '', (string) $value);

        if (! is_string($phone) || ! $this->isValid($phone)) {
            $fail('O campo :attribute não é um número de telefone válido.');
        }
    }

    private function isValid(string $phone): bool
    {
        if (! in_array(strlen($phone), [10, 11], true)) {
            return false;
        }

        $ddd = (int) substr($phone, 0, 2);

        if ($ddd < 11 || $ddd > 99) {
            return false;
        }

        // Mobile numbers have 9 digits after the DDD and must start with 9.
        if (strlen($phone) === 11 && $phone[2] !== '9') {
            return false;
        }

        $subscriberNumber = substr($phone, 2);

        // Reject numbers where every digit repeats (e.g. 999999999).
        if (preg_match('/^(\d)\1+$/', $subscriberNumber) === 1) {
            return false;
        }

        return true;
    }
}
