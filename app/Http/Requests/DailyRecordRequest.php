<?php

namespace App\Http\Requests;

use App\Models\DailyRecord;
use Illuminate\Foundation\Http\FormRequest;

class DailyRecordRequest extends FormRequest
{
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
            'pse' => ['required', 'integer', 'between:'.DailyRecord::PSE_MIN.','.DailyRecord::PSE_MAX],
            'systolic_pressure' => ['required', 'integer', 'between:40,300', 'gt:diastolic_pressure'],
            'diastolic_pressure' => ['required', 'integer', 'between:20,200'],
            'max_heart_rate' => ['required', 'integer', 'between:30,250', 'gte:resting_heart_rate'],
            'resting_heart_rate' => ['required', 'integer', 'between:30,220'],
            'comment' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'systolic_pressure.gt' => 'A pressão sistólica deve ser maior que a pressão diastólica.',
            'max_heart_rate.gte' => 'A frequência cardíaca máxima não pode ser menor que a de repouso.',
        ];
    }
}
