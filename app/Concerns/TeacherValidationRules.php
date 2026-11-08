<?php

namespace App\Concerns;

use App\Rules\UniqueDigits;
use App\Rules\ValidBrazilianPhone;
use App\Rules\ValidCpf;

trait TeacherValidationRules
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Rules shared by every form that creates a teacher account.
     *
     * @return array<string, array<mixed>>
     */
    protected function teacherRules(): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules(),
            'password' => $this->passwordRules(),
            'document_number' => ['required', 'string', 'max:50', new ValidCpf, new UniqueDigits('users', 'document_number')],
            'phone' => ['required', 'string', 'max:30', new ValidBrazilianPhone],
            // Professores precisam ser maiores de idade.
            'date_birth' => ['required', 'date_format:d/m/Y', 'after:01/01/1900', 'before_or_equal:'.now()->subYears(18)->format('d/m/Y')],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function teacherMessages(): array
    {
        return [
            'date_birth.before_or_equal' => 'O professor deve ter pelo menos 18 anos.',
        ];
    }

    /**
     * Keeps only the digits of the CPF so the same document cannot be saved with and without the mask.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    protected function normalizeTeacherInput(array $input): array
    {
        if (isset($input['document_number'])) {
            $input['document_number'] = preg_replace('/\D/', '', (string) $input['document_number']);
        }

        return $input;
    }
}
