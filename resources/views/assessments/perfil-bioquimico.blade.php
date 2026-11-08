<x-layouts::app :title="__('Perfil Bioquímico')">
    <div class="app-shell app-stack max-w-5xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Perfil bioquímico</div>
                <h1 class="app-title">Cadastro de Aluno - Perfil Bioquímico</h1>
                <p class="app-subtitle">
                    Registre datas e valores dos exames bioquímicos para a ficha de {{ $sheet->student->name }}.
                </p>
            </div>

            <div class="app-actions">
                <a href="{{ route('assessments.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                    <flux:icon.arrow-left class="size-4" />
                    {{ __('Voltar') }}
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="app-alert-success">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="app-alert-error">
                <ul class="list-disc space-y-1 ps-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('perfil-bioquimico.store', [$sheet, $questionnaire]) }}" class="app-stack">
            @csrf
            <input type="hidden" name="idTreinamento" value="{{ $sheet->id }}">

            @foreach ($sections as $section)
                <div class="app-card">
                    <div class="app-card-header">
                        <h2 class="app-card-title">{{ $section['title'] }}</h2>
                        <p class="app-card-description">Informe até duas coletas para este marcador.</p>
                    </div>

                    <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-4">
                        @foreach ($section['fields'] as $field)
                            <div class="space-y-2">
                                <label for="{{ $field['name'] }}" class="app-label">
                                    {{ $field['label'] }}
                                </label>

                                <input
                                    id="{{ $field['name'] }}"
                                    name="{{ $field['name'] }}"
                                    type="text"
                                    value="{{ $field['value'] }}"
                                    maxlength="{{ $field['type'] === 'date-text' ? '10' : '50' }}"
                                    inputmode="{{ $field['type'] === 'date-text' ? 'numeric' : 'text' }}"
                                    placeholder="{{ $field['type'] === 'date-text' ? '00/00/0000' : '' }}"
                                    @if ($field['type'] === 'date-text') data-date-mask @endif
                                    class="app-input"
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
