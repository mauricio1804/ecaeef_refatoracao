<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Texto livre "seguro": letras (com acento), números, espaço e a pontuação comum de endereços e
 * descrições. Recusa HTML (< >), chaves, quebras de linha e outros símbolos que só chegariam ao
 * servidor por uma requisição adulterada.
 */
class SafeText implements ValidationRule
{
    public const PATTERN = "/^[\pL\pM\pN\p{Zs}'’.,:;()\/ºª°#&+\-]+$/u";

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value) || preg_match(self::PATTERN, $value) !== 1) {
            $fail('O campo :attribute contém caracteres não permitidos.');
        }
    }
}
