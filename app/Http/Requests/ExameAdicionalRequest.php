<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesDates;
use Illuminate\Foundation\Http\FormRequest;

class ExameAdicionalRequest extends FormRequest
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
            'tipo_do_exame' => ['required', 'string', 'max:50'],
            'data_exame' => ['required', 'date_format:'.self::DATE_FORMAT, 'before_or_equal:today', $this->notBeforeStudentBirthRule()],
            'resultados_principais' => ['required', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->notBeforeStudentBirthMessages(['data_exame']),
            'data_exame.before_or_equal' => 'A data do exame não pode estar no futuro.',
        ];
    }

    protected function dateFields(): array
    {
        return ['data_exame' => self::DATE_FORMAT];
    }
}
