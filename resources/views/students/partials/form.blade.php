@php
    /** @var \App\Models\Student|null $student */
    $student ??= null;
    $value = fn (string $field) => old($field, $student?->{$field});
    $retired = old('is_retired', $student ? (string) (int) $student->is_retired : null);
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
            <flux:input name="document_number" :label="__('Document Number')" :value="$value('document_number')" required />
            <flux:input name="email" type="email" :label="__('Email')" :value="$value('email')" required />
            <flux:input name="phone" :label="__('Phone')" :value="$value('phone')" placeholder="(11) 98765-4321" required />
            <flux:input name="date_birth" type="text" inputmode="numeric" maxlength="10" placeholder="00/00/0000" data-date-mask :label="__('Date birth')" :value="old('date_birth', $student?->date_birth?->format('d/m/Y'))" required />

            <div class="space-y-2">
                <label for="gender" class="app-label">{{ __('Gender') }}<span class="app-required">*</span></label>
                <select id="gender" name="gender" class="app-input" required>
                    <option value="" disabled @selected($value('gender') === null)>Selecione</option>
                    @foreach (\App\Models\Student::GENDERS as $option)
                        <option value="{{ $option }}" @selected($value('gender') === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>

            <flux:input name="occupation" :label="__('Occupation')" :value="$value('occupation')" required />

            <div class="space-y-2">
                <label for="is_retired" class="app-label">Aposentado(a)?<span class="app-required">*</span></label>
                <select id="is_retired" name="is_retired" class="app-input" required>
                    <option value="" disabled @selected($retired === null)>Selecione</option>
                    <option value="0" @selected($retired === '0')>Não</option>
                    <option value="1" @selected($retired === '1')>Sim</option>
                </select>
            </div>

            <div class="space-y-2">
                <label for="marital_status" class="app-label">{{ __('Marital status') }}<span class="app-required">*</span></label>
                <select id="marital_status" name="marital_status" class="app-input" required>
                    <option value="" disabled @selected($value('marital_status') === null)>Selecione</option>
                    @foreach (\App\Models\Student::MARITAL_STATUSES as $option)
                        <option value="{{ $option }}" @selected($value('marital_status') === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-2">
                <label for="education_level" class="app-label">{{ __('Education level') }}<span class="app-required">*</span></label>
                <select id="education_level" name="education_level" class="app-input" required>
                    <option value="" disabled @selected($value('education_level') === null)>Selecione</option>
                    @foreach (\App\Models\Student::EDUCATION_LEVELS as $option)
                        <option value="{{ $option }}" @selected($value('education_level') === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-2">
                <label for="social_class" class="app-label">Renda mensal (pessoa ou família)<span class="app-required">*</span></label>
                <select id="social_class" name="social_class" class="app-input" required>
                    <option value="" disabled @selected($value('social_class') === null)>Selecione</option>
                    @foreach (\App\Models\Student::INCOME_RANGES as $option)
                        <option value="{{ $option }}" @selected($value('social_class') === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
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
            <flux:input name="emergency_contact_phone" :label="__('Phone')" :value="$value('emergency_contact_phone')" placeholder="(11) 98765-4321" />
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
