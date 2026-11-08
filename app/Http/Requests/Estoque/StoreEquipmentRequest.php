<?php

namespace App\Http\Requests\Estoque;

use App\Models\Estoque\Equipment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:255'],
            'asset_number' => ['required', 'string', 'max:255', Rule::unique(Equipment::class)->ignore($this->route('equipment'))],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nome',
            'description' => 'descrição',
            'asset_number' => 'número de patrimônio',
            'stock_quantity' => 'quantidade em estoque',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'description' => trim((string) $this->input('description')),
            'asset_number' => trim((string) $this->input('asset_number')),
        ]);
    }
}
