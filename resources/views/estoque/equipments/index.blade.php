<x-layouts::app title="Equipamentos">
    <div class="app-shell app-stack max-w-6xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Estoque</div>
                <h1 class="app-title">Equipamentos</h1>
                <p class="app-subtitle">Consulte os equipamentos, patrimônios e quantidades disponíveis no cadastro.</p>
            </div>

            <div class="app-actions">
                <a href="{{ route('equipments.create') }}" wire:navigate class="app-button app-button-primary">
                    <flux:icon.plus class="size-4" />
                    Novo equipamento
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="app-alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="app-alert-error">{{ $errors->first() }}</div>
        @endif

        <div class="app-card">
            <div class="app-card-header">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h2 class="app-card-title">Equipamentos cadastrados</h2>
                        <p class="app-card-description">{{ $equipments->total() }} equipamento(s) encontrado(s).</p>
                    </div>

                    <form method="GET" action="{{ route('equipments.index') }}" class="flex w-full flex-col gap-2 sm:flex-row lg:max-w-xl">
                        <label for="equipment-search" class="sr-only">Buscar equipamento</label>
                        <input id="equipment-search" name="search" value="{{ $search }}" type="search" placeholder="Nome, patrimônio ou descrição" class="app-input">
                        <button type="submit" class="app-button app-button-secondary">
                            <flux:icon.magnifying-glass class="size-4" />
                            Buscar
                        </button>
                        @if ($search !== '')
                            <a href="{{ route('equipments.index') }}" wire:navigate class="app-button app-button-secondary">Limpar</a>
                        @endif
                    </form>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="app-table">
                    <thead class="app-table-head">
                        <tr>
                            <th class="px-6 py-3">Equipamento</th>
                            <th class="px-4 py-3">Nº de patrimônio</th>
                            <th class="px-4 py-3 text-right">Disponível / Total</th>
                            <th class="px-6 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($equipments as $equipment)
                            <tr class="app-table-row">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-zinc-950 dark:text-white">{{ $equipment->name }}</div>
                                    <div class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $equipment->description }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-zinc-700 dark:text-zinc-300">{{ $equipment->asset_number }}</td>
                                <td class="px-6 py-4 text-right">
                                    <span @class([
                                        'app-badge',
                                        'app-badge-contacted' => $equipment->available_quantity > 0,
                                        'app-badge-inactive' => $equipment->available_quantity === 0,
                                    ])>
                                        {{ $equipment->available_quantity }} / {{ $equipment->stock_quantity }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('equipments.edit', $equipment) }}" wire:navigate class="app-button app-button-secondary">
                                            <flux:icon.pencil-square class="size-4" />
                                            Editar
                                        </a>
                                        <form method="POST" action="{{ route('equipments.destroy', $equipment) }}"
                                            onsubmit="return confirm('Excluir o equipamento ' + @js($equipment->name) + '? Ele deixará de aparecer no estoque e nos novos empréstimos.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="app-button app-button-danger">
                                                <flux:icon.trash class="size-4" />
                                                Excluir
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center">
                                    <div class="text-sm font-semibold text-zinc-950 dark:text-white">Nenhum equipamento encontrado</div>
                                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Cadastre o primeiro equipamento para iniciar o controle do estoque.</p>
                                    <a href="{{ route('equipments.create') }}" wire:navigate class="app-button app-button-primary mt-4">
                                        <flux:icon.plus class="size-4" />
                                        Cadastrar equipamento
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($equipments->hasPages())
                <div class="border-t border-zinc-200 px-6 py-4 dark:border-zinc-800">{{ $equipments->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts::app>
