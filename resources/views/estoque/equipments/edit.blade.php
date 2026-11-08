<x-layouts::app title="Editar equipamento">
    <div class="app-shell app-stack max-w-4xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Estoque</div>
                <h1 class="app-title">Editar equipamento</h1>
                <p class="app-subtitle">Atualize os dados ou a quantidade total de {{ $equipment->name }}, por exemplo ao receber novas unidades.</p>
            </div>

            <div class="app-actions">
                <a href="{{ route('equipments.index') }}" wire:navigate class="app-button app-button-secondary">
                    <flux:icon.arrow-left class="size-4" />
                    Voltar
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

        <form method="POST" action="{{ route('equipments.update', $equipment) }}" class="app-card">
            @csrf
            @method('PUT')

            <div class="app-card-header">
                <h2 class="app-card-title">Dados do equipamento</h2>
                <p class="app-card-description">O número de patrimônio deve identificar o equipamento de forma única.</p>
            </div>

            @include('estoque.equipments.partials.form', ['equipment' => $equipment, 'unitsInUse' => $unitsInUse])

            <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 p-5 dark:border-zinc-800 sm:flex-row sm:justify-end sm:p-6">
                <a href="{{ route('equipments.index') }}" wire:navigate class="app-button app-button-secondary">Cancelar</a>
                <button type="submit" class="app-button app-button-primary">
                    <flux:icon.check class="size-4" />
                    Salvar alterações
                </button>
            </div>
        </form>
    </div>
</x-layouts::app>
