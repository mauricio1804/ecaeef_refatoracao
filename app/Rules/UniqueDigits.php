<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Checks uniqueness comparing only the digits of the value, so documents and phones typed with
 * or without a mask ("529.982.247-25" / "52998224725", "(11) 98765-4321" / "11987654321")
 * are treated as the same value.
 */
class UniqueDigits implements ValidationRule
{
    public function __construct(
        private readonly string $table,
        private readonly string $column,
        private readonly mixed $ignoreId = null,
        private readonly bool $ignoreSoftDeleted = false,
        private readonly string $message = 'Este :attribute já está cadastrado.',
    ) {}

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_int($value)) {
            return; // outras regras do campo (string, CPF...) já recusam valores que não são texto
        }

        $digits = (string) preg_replace('/\D/', '', (string) $value);

        if ($digits === '') {
            return;
        }

        $normalizedColumn = $this->column;

        foreach (['.', '-', '/', ' ', '(', ')', '+'] as $character) {
            $normalizedColumn = "REPLACE({$normalizedColumn}, '{$character}', '')";
        }

        $ignoreId = is_object($this->ignoreId) ? $this->ignoreId->getKey() : $this->ignoreId;

        $exists = DB::table($this->table)
            ->whereRaw("{$normalizedColumn} = ?", [$digits])
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->when($this->ignoreSoftDeleted, fn ($query) => $query->whereNull('deleted_at'))
            ->exists();

        if ($exists) {
            $fail($this->message);
        }
    }
}
