<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesDates;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceFilterRequest extends FormRequest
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
            'tab' => ['nullable', Rule::in(['daily-records', 'trainings', 'attendance'])],
            'from' => ['nullable', 'date_format:'.self::DATE_FORMAT],
            'to' => array_filter([
                'nullable',
                'date_format:'.self::DATE_FORMAT,
                $this->filled('from') ? 'after_or_equal:from' : null,
            ]),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'from' => 'data inicial',
            'to' => 'data final',
        ];
    }

    protected function dateFields(): array
    {
        return [
            'from' => self::DATE_FORMAT,
            'to' => self::DATE_FORMAT,
        ];
    }
}
