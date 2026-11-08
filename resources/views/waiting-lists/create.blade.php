<x-layouts::app :title="__('Novo registro')">
    <div class="app-shell app-stack max-w-4xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Lista de espera</div>
                <h1 class="app-title">Novo registro</h1>
                <p class="app-subtitle">Cadastre uma pessoa na lista de espera.</p>
            </div>

            <div class="app-actions">
                <a href="{{ route('waitingLists.index') }}" wire:navigate class="app-button app-button-secondary">
                    <flux:icon.arrow-left class="size-4" />
                    Voltar
                </a>
            </div>
        </div>

        @include('waiting-lists.partials.form', [
            'action' => route('waitingLists.store'),
            'method' => 'POST',
            'submitLabel' => 'Salvar registro',
        ])
    </div>
</x-layouts::app>
