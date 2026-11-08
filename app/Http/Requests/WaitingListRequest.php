<?php

namespace App\Http\Requests;

use App\Rules\PersonName;
use App\Rules\UniqueDigits;
use App\Rules\ValidBrazilianPhone;
use Illuminate\Foundation\Http\FormRequest;

class WaitingListRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255', new PersonName],
            'priority' => ['required', 'integer', 'between:0,32767'],
            'phone' => [
                'required',
                'string',
                'max:50',
                new ValidBrazilianPhone,
                new UniqueDigits(
                    'waiting_lists',
                    'phone',
                    ignoreId: $this->route('waiting_list'),
                    ignoreSoftDeleted: true,
                    message: 'Já existe uma pessoa na lista de espera com este telefone.',
                ),
            ],
            'comment' => ['nullable', 'string', 'max:5000'],
            'other_contact' => ['nullable', 'string', 'max:255'],
        ];
    }
}
