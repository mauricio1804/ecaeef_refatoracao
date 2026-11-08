<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesDates;
use Illuminate\Foundation\Http\FormRequest;

class MedicamentoContinuoRequest extends FormRequest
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
        return [
            'nome_comercial' => ['required', 'string', 'max:50'],
            'nome_cientifico' => ['required', 'string', 'max:50'],
            'dosagem' => ['required', 'string', 'max:50'],
            'posologia' => ['required', 'string', 'max:50'],
            'inicio' => ['required', 'date_format:'.self::DATE_FORMAT, 'before_or_equal:today', $this->notBeforeStudentBirthRule()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->notBeforeStudentBirthMessages(['inicio']),
            'inicio.before_or_equal' => 'O início do uso do medicamento não pode estar no futuro.',
        ];
    }

    protected function dateFields(): array
    {
        return ['inicio' => self::DATE_FORMAT];
    }
}
