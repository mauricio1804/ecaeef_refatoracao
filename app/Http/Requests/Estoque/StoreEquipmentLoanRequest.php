<?php

namespace App\Http\Requests\Estoque;

use App\Http\Requests\Concerns\NormalizesDates;
use App\Models\Estoque\Equipment;
use App\Rules\PersonName;
use App\Rules\ValidBrazilianPhone;
use App\Rules\ValidCpf;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEquipmentLoanRequest extends FormRequest
{
    use NormalizesDates;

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
            'loanee_name' => ['required', 'string', 'max:255', new PersonName],
            'loanee_cpf' => ['required', 'digits:11', new ValidCpf],
            'loanee_phone' => ['required', 'string', 'max:255', new ValidBrazilianPhone],
            'loaned_at' => [
                'required',
                'date_format:'.self::DATETIME_FORMAT,
                'after_or_equal:01/01/2000 00:00',
                'before_or_equal:'.now()->endOfDay()->format(self::DATETIME_FORMAT),
            ],
            'due_at' => ['required', 'date_format:'.self::DATETIME_FORMAT, 'after:loaned_at'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.equipment_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists(Equipment::class, 'id')->whereNull('deleted_at'),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:4294967295'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'loaned_at.before_or_equal' => 'A data do empréstimo não pode ser posterior a hoje.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'loanee_name' => 'nome do responsável',
            'loanee_cpf' => 'CPF do responsável',
            'loanee_phone' => 'telefone do responsável',
            'loaned_at' => 'data do empréstimo',
            'due_at' => 'data prevista de devolução',
            'items' => 'equipamentos',
            'items.*.equipment_id' => 'equipamento',
            'items.*.quantity' => 'quantidade',
        ];
    }

    protected function dateFields(): array
    {
        return [
            'loaned_at' => self::DATETIME_FORMAT,
            'due_at' => self::DATETIME_FORMAT,
        ];
    }

    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))
            ->filter(fn ($item) => is_array($item) && ($item['selected'] ?? null))
            ->map(fn ($item) => [
                'equipment_id' => $item['equipment_id'] ?? null,
                'quantity' => $item['quantity'] ?? null,
            ])
            ->values()
            ->all();

        $this->merge([
            'loanee_name' => trim((string) $this->input('loanee_name')),
            'loanee_cpf' => preg_replace('/\D+/', '', (string) $this->input('loanee_cpf')),
            'loanee_phone' => trim((string) $this->input('loanee_phone')),
            'items' => $items,
        ]);
    }
}
