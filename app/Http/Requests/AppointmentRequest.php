<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesDates;
use App\Models\Appointment;
use App\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AppointmentRequest extends FormRequest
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
            'sheet_id' => [
                'required',
                'integer',
                Rule::exists('sheets', 'id')->where(fn ($query) => $query
                    ->whereNull('deleted_at')
                    ->whereIn('student_id', Student::query()->select('id'))),
            ],
            'end_date' => ['required', 'date_format:'.self::DATE_FORMAT, 'after_or_equal:today'],
            'appointment_time' => ['required', 'date_format:H:i'],
            'weekday' => ['required', 'integer', Rule::in(array_keys(Appointment::weekdays()))],
            'category' => ['required', 'integer', Rule::in(array_keys(Appointment::categories()))],
            'comment' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sheet_id.exists' => 'Selecione um aluno ativo.',
        ];
    }

    protected function dateFields(): array
    {
        return ['end_date' => self::DATE_FORMAT];
    }
}
