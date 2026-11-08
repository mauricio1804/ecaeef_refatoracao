<x-layouts::app :title="__('Novo treinamento')">
    <div class="app-shell app-stack max-w-6xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Treinamentos</div>
                <h1 class="app-title">Nova ficha de treino</h1>
                <p class="app-subtitle">
                    Cadastre o período, observações e exercícios do treinamento de {{ $sheet->student->name }}.
                </p>
            </div>

            <div class="app-actions">
                <a href="{{ route('treinamentos.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                    <flux:icon.arrow-left class="size-4" />
                    Voltar
                </a>
            </div>
        </div>

        @include('treinamentos.partials.form', [
            'action' => route('treinamentos.store', $sheet),
            'method' => 'POST',
            'submitLabel' => 'Salvar treinamento',
        ])
    </div>
</x-layouts::app>
