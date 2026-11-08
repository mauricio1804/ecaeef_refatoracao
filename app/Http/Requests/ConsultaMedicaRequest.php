<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesDates;
use Illuminate\Foundation\Http\FormRequest;

class ConsultaMedicaRequest extends FormRequest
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
            'especialidade' => ['required', 'string', 'max:50'],
            'data_aproximada' => ['required', 'date_format:'.self::DATE_FORMAT, 'before_or_equal:today', $this->notBeforeStudentBirthRule()],
            'motivo' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->notBeforeStudentBirthMessages(['data_aproximada']),
            'data_aproximada.before_or_equal' => 'A data da consulta não pode estar no futuro.',
        ];
    }

    protected function dateFields(): array
    {
        return ['data_aproximada' => self::DATE_FORMAT];
    }
}
