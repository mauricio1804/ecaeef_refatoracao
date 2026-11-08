<?php

namespace App\Http\Requests;

use App\Concerns\TeacherValidationRules;
use App\Http\Requests\Concerns\NormalizesDates;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTeacherRequest extends FormRequest
{
    use NormalizesDates, TeacherValidationRules;

    /**
     * Determine whether the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->teacherRules(),
            'role' => ['required', 'string', Rule::in(array_keys(User::roles()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->teacherMessages();
    }

    protected function prepareForValidation(): void
    {
        $this->merge($this->normalizeTeacherInput($this->only('document_number')));
    }

    protected function dateFields(): array
    {
        return ['date_birth' => self::DATE_FORMAT];
    }
}
