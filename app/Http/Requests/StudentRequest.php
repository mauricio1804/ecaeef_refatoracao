<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesDates;
use App\Models\EducationLevel;
use App\Models\Gender;
use App\Models\IncomeRange;
use App\Models\MaritalStatus;
use App\Models\RetirementStatus;
use App\Rules\PersonName;
use App\Rules\SafeText;
use App\Rules\UniqueDigits;
use App\Rules\ValidBrazilianPhone;
use App\Rules\ValidCpf;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    use NormalizesDates;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        $student = $this->route('student');

        return [
            'name' => ['required', 'string', 'max:255', new PersonName],
            'document_number' => ['required', 'string', new ValidCpf, new UniqueDigits('students', 'document_number', ignoreId: $student)],
            'email' => ['required', 'string', $this->emailRule(), 'max:255', Rule::unique('students', 'email')->ignore($student)],
            'phone' => ['required', 'string', 'max:255', new ValidBrazilianPhone],
            // Idade mínima do aluno: 15 anos.
            'date_birth' => ['required', 'date_format:'.self::DATE_FORMAT, 'after:01/01/1900', 'before_or_equal:'.now()->subYears(15)->format(self::DATE_FORMAT)],
            'gender_id' => ['required', 'integer', Rule::exists(Gender::class, 'id')],
            'occupation' => ['required', 'string', 'max:255', 'regex:/\pL/u', new SafeText],
            'retirement_status_id' => ['required', 'integer', Rule::exists(RetirementStatus::class, 'id')],
            'marital_status_id' => ['required', 'integer', Rule::exists(MaritalStatus::class, 'id')],
            'education_level_id' => ['required', 'integer', Rule::exists(EducationLevel::class, 'id')],
            'income_range_id' => ['required', 'integer', Rule::exists(IncomeRange::class, 'id')],
            'street' => ['nullable', 'string', 'max:255', new SafeText],
            'number' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'complement' => ['nullable', 'string', 'max:255', new SafeText],
            'neighborhood' => ['nullable', 'string', 'max:255', new SafeText],
            'city' => ['nullable', 'string', 'max:255', 'regex:/^[\pL\pM\s\'.\-]+$/u'],
            'zip_code' => ['nullable', 'string', 'regex:/^\d{5}-?\d{3}$/', 'not_regex:/^(\d)\1{4}-?\1{3}$/'],
            'emergency_contact_name' => ['nullable', 'required_with:emergency_contact_phone,emergency_contact_kinship', 'string', 'max:255', new PersonName],
            'emergency_contact_kinship' => ['nullable', 'string', 'max:100', 'regex:/\pL/u', new SafeText],
            'emergency_contact_phone' => ['nullable', 'required_with:emergency_contact_name', 'string', 'max:255', new ValidBrazilianPhone, $this->differentFromStudentPhone()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'gender_id' => 'sexo',
            'retirement_status_id' => 'aposentado(a)',
            'marital_status_id' => 'estado civil',
            'education_level_id' => 'escolaridade',
            'income_range_id' => 'renda mensal',
            'complement' => 'complemento',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_birth.before_or_equal' => 'O aluno deve ter pelo menos 15 anos.',
            'occupation.regex' => 'O campo ocupação deve conter letras.',
            'emergency_contact_kinship.regex' => 'O campo parentesco deve conter letras.',
            'city.regex' => 'O campo cidade deve conter apenas letras.',
            'zip_code.regex' => 'O CEP deve estar no formato 00000-000.',
            'zip_code.not_regex' => 'O CEP informado não é válido.',
            'emergency_contact_name.required_with' => 'Informe o nome do contato de emergência.',
            'emergency_contact_phone.required_with' => 'Informe o telefone do contato de emergência.',
        ];
    }

    private function differentFromStudentPhone(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $digits = fn ($phone): string => is_string($phone) ? (string) preg_replace('/\D/', '', $phone) : '';

            if ($digits($value) !== '' && $digits($value) === $digits($this->input('phone'))) {
                $fail('O telefone de emergência deve ser diferente do telefone do aluno.');
            }
        };
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('document_number')) && $this->filled('document_number')) {
            $this->merge(['document_number' => preg_replace('/\D/', '', (string) $this->input('document_number'))]);
        }

        if (is_string($this->input('email')) && $this->filled('email')) {
            $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
        }
    }

    protected function dateFields(): array
    {
        return ['date_birth' => self::DATE_FORMAT];
    }

    /**
     * The DNS check confirms the e-mail domain exists (catches typos such as "gmial.com"),
     * but needs the server to resolve DNS, so it only runs in production.
     */
    private function emailRule(): string
    {
        return app()->isProduction() ? 'email:rfc,dns' : 'email:rfc';
    }
}
