<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesDates;
use Illuminate\Foundation\Http\FormRequest;

class TrainingProgramRequest extends FormRequest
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
            'started_at' => ['required', 'date_format:'.self::DATE_FORMAT, $this->notBeforeStudentBirthRule()],
            'ended_at' => ['required', 'date_format:'.self::DATE_FORMAT, 'after_or_equal:started_at'],
            'comment' => ['nullable', 'string', 'max:300'],
            'exercises' => ['required', 'array', 'min:1'],
            'exercises.*.name' => ['required', 'string', 'max:255', 'regex:/\pL/u'],
            'exercises.*.series' => ['required', 'integer', 'min:1', 'max:100'],
            'exercises.*.intensity' => ['required', 'integer', 'min:0', 'max:100'],
            'exercises.*.repetition_number' => ['required', 'integer', 'min:1', 'max:1000'],
            'exercises.*.time_interval' => ['required', 'integer', 'min:0', 'max:3600'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->notBeforeStudentBirthMessages(['started_at']),
            'ended_at.after_or_equal' => 'A previsão de término deve ser igual ou posterior à data de início.',
            'exercises.*.name.regex' => 'O nome do exercício deve conter letras.',
            'exercises.*.time_interval.max' => 'O intervalo não pode passar de 3600 segundos (1 hora).',
        ];
    }

    protected function dateFields(): array
    {
        return [
            'started_at' => self::DATE_FORMAT,
            'ended_at' => self::DATE_FORMAT,
        ];
    }
}
