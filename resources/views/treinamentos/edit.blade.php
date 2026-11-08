<x-layouts::app :title="__('Editar treinamento')">
    <div class="app-shell app-stack max-w-6xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Treinamentos</div>
                <h1 class="app-title">Editar ficha de treino</h1>
                <p class="app-subtitle">
                    Atualize período, observações e exercícios do treinamento de {{ $sheet->student->name }}.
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
            'action' => route('treinamentos.update', [$sheet, $treinamento]),
            'method' => 'PUT',
            'submitLabel' => 'Salvar alterações',
            'treinamento' => $treinamento,
        ])
    </div>
</x-layouts::app>
