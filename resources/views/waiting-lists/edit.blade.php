<x-layouts::app :title="__('Editar registro')">
    <div class="app-shell app-stack max-w-4xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Lista de espera</div>
                <h1 class="app-title">Editar registro</h1>
                <p class="app-subtitle">Atualize os dados de {{ $waitingList->name }}.</p>
            </div>

            <div class="app-actions">
                <a href="{{ route('waitingLists.index') }}" wire:navigate class="app-button app-button-secondary">
                    <flux:icon.arrow-left class="size-4" />
                    Voltar
                </a>
            </div>
        </div>

        @include('waiting-lists.partials.form', [
            'action' => route('waitingLists.update', $waitingList),
            'method' => 'PUT',
            'submitLabel' => 'Salvar alterações',
            'waitingList' => $waitingList,
        ])
    </div>
</x-layouts::app>
