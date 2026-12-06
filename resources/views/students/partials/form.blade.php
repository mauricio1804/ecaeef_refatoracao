@php
    /** @var \App\Models\Student|null $student */
    $student ??= null;
    $value = fn (string $field) => old($field, $student?->{$field});
    $selected = fn (string $field) => ($current = $value($field)) === null ? null : (string) $current;

    // CPF é gravado só com dígitos; a máscara 000.000.000-00 existe apenas na tela.
    $cpfDigits = preg_replace('/\D/', '', (string) $value('document_number'));
    $cpf = strlen($cpfDigits) === 11
        ? substr($cpfDigits, 0, 3).'.'.substr($cpfDigits, 3, 3).'.'.substr($cpfDigits, 6, 3).'-'.substr($cpfDigits, 9, 2)
        : $value('document_number');

    // Telefones já salvos sem formatação aparecem com a mesma máscara usada na digitação.
    $phone = function (string $field) use ($value) {
        $digits = preg_replace('/\D/', '', (string) $value($field));

        return match (strlen($digits)) {
            11 => '('.substr($digits, 0, 2).') '.substr($digits, 2, 5).'-'.substr($digits, 7),
            10 => '('.substr($digits, 0, 2).') '.substr($digits, 2, 4).'-'.substr($digits, 6),
            default => $value($field),
        };
    };

    $select = fn (string $field, string $label, $options) => compact('field', 'label', 'options');
@endphp

<form method="POST" action="{{ $student ? route('students.update', $student) : route('students.store') }}" class="app-stack">
    @csrf
    @if ($student)
        @method('PUT')
    @endif

    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">{{ __('Basic information') }}</h2>
            <p class="app-card-description">Campos principais para identificar e contatar o aluno.</p>
        </div>

        <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
            <flux:input name="name" :label="__('Name')" :value="$value('name')" required autofocus />
            <flux:input name="document_number" :label="__('Document Number')" :value="$cpf" placeholder="000.000.000-00" inputmode="numeric" maxlength="14" data-cpf-mask required />
            <flux:input name="email" type="email" :label="__('Email')" :value="$value('email')" placeholder="nome@exemplo.com" required />
            <flux:input name="phone" :label="__('Phone')" :value="$phone('phone')" placeholder="(11) 98765-4321" inputmode="numeric" maxlength="15" data-phone-mask required />
            <flux:input name="date_birth" type="text" inputmode="numeric" maxlength="10" placeholder="00/00/0000" data-date-mask :label="__('Date birth')" :value="old('date_birth', $student?->date_birth?->format('d/m/Y'))" required />

            <flux:input name="occupation" :label="__('Occupation')" :value="$value('occupation')" required />

            @foreach ([
                $select('gender_id', __('Gender'), $genders),
                $select('retirement_status_id', 'Aposentado(a)?', $retirementStatuses),
                $select('marital_status_id', __('Marital status'), $maritalStatuses),
                $select('education_level_id', __('Education level'), $educationLevels),
                $select('income_range_id', 'Renda mensal (pessoa ou família)', $incomeRanges),
            ] as $lookup)
                <div class="space-y-2">
                    <label for="{{ $lookup['field'] }}" class="app-label">{{ $lookup['label'] }}<span class="app-required">*</span></label>
                    <select id="{{ $lookup['field'] }}" name="{{ $lookup['field'] }}" class="app-input" required>
                        <option value="" disabled @selected($selected($lookup['field']) === null)>Selecione</option>
                        @foreach ($lookup['options'] as $option)
                            <option value="{{ $option->id }}" @selected($selected($lookup['field']) === (string) $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endforeach
        </div>
    </div>

    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">{{ __('Address') }}</h2>
            <p class="app-card-description">Informações opcionais para localização e acompanhamento.</p>
        </div>

        <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
            <div class="space-y-1 sm:col-span-2 sm:max-w-xs">
                <flux:input
                    id="zip_code"
                    name="zip_code"
                    :label="__('Zip code')"
                    :value="$value('zip_code')"
                    placeholder="00000-000"
                    inputmode="numeric"
                    maxlength="9"
                    autocomplete="postal-code"
                />
                <p id="zip_code-feedback" class="text-xs text-zinc-500 dark:text-zinc-400"></p>
            </div>

            <flux:input id="street" name="street" :label="__('Street')" :value="$value('street')" />
            <flux:input id="neighborhood" name="neighborhood" :label="__('Neighborhood')" :value="$value('neighborhood')" />
            <flux:input id="city" name="city" :label="__('City')" :value="$value('city')" />
            <flux:input id="number" name="number" type="number" :label="__('Number')" :value="$value('number')" />
            <flux:input id="complement" name="complement" :label="__('Complement')" :value="$value('complement')" placeholder="Apto, bloco, casa, referência..." />
        </div>
    </div>

    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">{{ __('Emergency contact') }}</h2>
            <p class="app-card-description">Pessoa de referência para situações de urgência.</p>
        </div>

        <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
            <flux:input name="emergency_contact_name" :label="__('Name')" :value="$value('emergency_contact_name')" />
            <flux:input name="emergency_contact_kinship" :label="__('Kinship')" :value="$value('emergency_contact_kinship')" />
            <flux:input name="emergency_contact_phone" :label="__('Phone')" :value="$phone('emergency_contact_phone')" placeholder="(11) 98765-4321" inputmode="numeric" maxlength="15" data-phone-mask />
        </div>
    </div>

    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <a href="{{ route('students.index') }}" wire:navigate class="app-button app-button-secondary">
            {{ __('Cancel') }}
        </a>

        <button type="submit" class="app-button app-button-primary">
            <flux:icon.check class="size-4" />
            {{ $student ? __('Save') : __('Create') }}
        </button>
    </div>
</form>

<script>
    (function () {
        const zipInput = document.getElementById('zip_code');
        const feedback = document.getElementById('zip_code-feedback');
        const streetInput = document.getElementById('street');
        const neighborhoodInput = document.getElementById('neighborhood');
        const cityInput = document.getElementById('city');
        const numberInput = document.getElementById('number');

        if (!zipInput) {
            return;
        }

        function setFeedback(message, isError) {
            feedback.textContent = message;
            feedback.classList.toggle('text-red-600', Boolean(isError));
            feedback.classList.toggle('dark:text-red-400', Boolean(isError));
            feedback.classList.toggle('text-zinc-500', !isError);
            feedback.classList.toggle('dark:text-zinc-400', !isError);
        }

        zipInput.addEventListener('input', function () {
            const digits = zipInput.value.replace(/\D/g, '').slice(0, 8);
            zipInput.value = digits.length > 5 ? `${digits.slice(0, 5)}-${digits.slice(5)}` : digits;
        });

        async function lookupCep() {
            const cep = zipInput.value.replace(/\D/g, '');

            if (cep.length !== 8) {
                return;
            }

            setFeedback('Buscando endereço...', false);

            try {
                const response = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
                const data = await response.json();

                if (data.erro) {
                    setFeedback('CEP não encontrado. Preencha o endereço manualmente.', true);
                    return;
                }

                streetInput.value = data.logradouro || '';
                neighborhoodInput.value = data.bairro || '';
                cityInput.value = data.localidade || '';
                setFeedback('Endereço encontrado.', false);
                numberInput.focus();
            } catch (error) {
                setFeedback('Não foi possível buscar o CEP agora. Preencha o endereço manualmente.', true);
            }
        }

        zipInput.addEventListener('blur', lookupCep);
        zipInput.addEventListener('input', function () {
            if (zipInput.value.replace(/\D/g, '').length === 8) {
                lookupCep();
            }
        });
    })();
</script>
