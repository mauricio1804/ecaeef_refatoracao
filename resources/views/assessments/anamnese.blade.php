<x-layouts::app :title="__('Cadastro Anamnese')">
    <div class="app-shell app-stack max-w-5xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Anamnese</div>
                <h1 class="app-title">Cadastro de Aluno - Anamnese</h1>
                <p class="app-subtitle">
                    Responda os campos obrigatórios para a ficha de {{ $sheet->student->name }}.
                </p>
            </div>

            <div class="app-actions">
                <a href="{{ route('assessments.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                    <flux:icon.arrow-left class="size-4" />
                    {{ __('Voltar') }}
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="app-alert-error">
                <ul class="list-disc space-y-1 ps-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('assessments.store', [$sheet, $questionnaire]) }}" class="app-card">
            @csrf
            <input type="hidden" name="idTreinamento" value="{{ $sheet->id }}">

            <div class="app-card-header">
                <h2 class="app-card-title">Informações da anamnese</h2>
                <p class="app-card-description">Campos marcados com asterisco são obrigatórios.</p>
            </div>

            <div class="grid gap-5 p-5 sm:p-6">
                @foreach ($fields as $field)
                    <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-800 dark:bg-zinc-950" @isset($field['depends_on']) data-depends-on="{{ $field['depends_on'] }}" @endisset>
                        <label for="{{ $field['name'] }}" class="app-label">
                            {{ $field['label'] }}@if ($field['required'])<span class="app-required">*</span>@endif
                        </label>

                        @if ($field['type'] === 'select')
                            <select id="{{ $field['name'] }}" name="{{ $field['name'] }}" class="app-input mt-2" @if($field['required']) required @endif>
                                <option disabled @selected(old($field['name'], $field['value']) === null || old($field['name'], $field['value']) === '')>Selecione uma opção</option>
                                @foreach ($field['options'] as $option)
                                    <option value="{{ $option }}" @selected(old($field['name'], $field['value']) === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                        @elseif ($field['type'] === 'select-bool')
                            <select id="{{ $field['name'] }}" name="{{ $field['name'] }}" class="app-input mt-2" @if($field['required']) required @endif>
                                @foreach ($field['options'] as $label => $value)
                                    <option value="{{ $value }}" @selected((string) old($field['name'], $field['value']) === (string) $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        @elseif ($field['type'] === 'select-number')
                            <select id="{{ $field['name'] }}" name="{{ $field['name'] }}" class="app-input mt-2" @if($field['required']) required @endif>
                                <option disabled @selected(old($field['name'], $field['value']) === null || old($field['name'], $field['value']) === '')>Selecione uma opção</option>
                                @foreach ($field['options'] as $option)
                                    <option value="{{ $option }}" @selected((string) old($field['name'], $field['value']) === (string) $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                        @elseif ($field['type'] === 'textarea')
                            <textarea id="{{ $field['name'] }}" name="{{ $field['name'] }}" rows="3" class="app-input mt-2" @if($field['required']) required @endif>{{ old($field['name'], $field['value']) }}</textarea>
                        @elseif ($field['type'] === 'date-text')
                            <input id="{{ $field['name'] }}" name="{{ $field['name'] }}" type="text" inputmode="numeric" maxlength="10" placeholder="00/00/0000" data-date-mask value="{{ old($field['name'], $field['value']) }}" class="app-input mt-2" @if($field['required']) required @endif>
                        @elseif ($field['type'] === 'number')
                            <input id="{{ $field['name'] }}" name="{{ $field['name'] }}" type="number" value="{{ old($field['name'], $field['value']) }}" class="app-input mt-2" @if($field['required']) required @endif>
                        @else
                            <input id="{{ $field['name'] }}" name="{{ $field['name'] }}" type="text" value="{{ old($field['name'], $field['value']) }}" class="app-input mt-2" @if($field['required']) required @endif>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 p-5 dark:border-zinc-800 sm:flex-row sm:justify-end sm:p-6">
                <a href="{{ route('assessments.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                    {{ __('Cancelar') }}
                </a>
                <button type="submit" class="app-button app-button-primary">
                    <flux:icon.check class="size-4" />
                    Salvar
                </button>
            </div>
        </form>
    </div>

    <script>
        // Runs right away too: when the page is opened through wire:navigate the
        // DOMContentLoaded/livewire:navigated events may have fired before this script.
        document.addEventListener('livewire:navigated', initializeAnamneseDependencies);
        document.addEventListener('DOMContentLoaded', initializeAnamneseDependencies);
        initializeAnamneseDependencies();

        function initializeAnamneseDependencies() {
            document.querySelectorAll('[data-depends-on]').forEach((wrapper) => {
                const parent = document.getElementById(wrapper.dataset.dependsOn);
                const control = wrapper.querySelector('input, select, textarea');

                if (!parent || !control || wrapper.dataset.initialized) {
                    return;
                }

                wrapper.dataset.initialized = 'true';

                const synchronize = () => {
                    const visible = parent.value === '1';
                    wrapper.classList.toggle('hidden', !visible);
                    control.disabled = !visible;
                };

                parent.addEventListener('change', synchronize);
                synchronize();
            });
        }
    </script>
</x-layouts::app>
