<x-layouts::app :title="__('Avaliação Funcional')">
    <div class="app-shell app-stack max-w-5xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Avaliação funcional</div>
                <h1 class="app-title">Cadastro de Aluno - Avaliação Funcional</h1>
                <p class="app-subtitle">
                    Registre medidas e informações funcionais para a ficha de {{ $sheet->student->name }}.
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

        <form method="POST" action="{{ route('assessments.store', [$sheet, $questionnaire]) }}" class="app-stack">
            @csrf
            <input type="hidden" name="idTreinamento" value="{{ $sheet->id }}">

            @foreach ($fields as $section)
                <div class="app-card">
                    <div class="app-card-header">
                        <h2 class="app-card-title">{{ $section['title'] }}</h2>
                    </div>

                    <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                        @foreach ($section['fields'] as $field)
                            <div class="space-y-2">
                                <label for="{{ $field['name'] }}" class="app-label">
                                    {{ $field['label'] }}@if ($field['required'])<span class="app-required">*</span>@endif
                                </label>

                                <input
                                    id="{{ $field['name'] }}"
                                    name="{{ $field['name'] }}"
                                    type="{{ $field['type'] }}"
                                    @if ($field['type'] === 'number') step="any" @endif
                                    value="{{ old($field['name'], $field['value']) }}"
                                    class="app-input"
                                    @if($field['required']) required @endif
                                >
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('assessments.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                    {{ __('Cancelar') }}
                </a>
                <button type="submit" class="app-button app-button-primary">
                    <flux:icon.check class="size-4" />
                    Finalizar
                </button>
            </div>
        </form>
    </div>
</x-layouts::app>
