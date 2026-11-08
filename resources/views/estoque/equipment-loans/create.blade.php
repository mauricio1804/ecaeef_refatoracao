<x-layouts::app title="Novo empréstimo">
    <div class="app-shell app-stack max-w-6xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Estoque</div>
                <h1 class="app-title">Novo empréstimo</h1>
                <p class="app-subtitle">Cadastre o responsável e selecione os equipamentos que serão emprestados.</p>
            </div>

            <div class="app-actions">
                <a href="{{ route('equipmentLoans.index') }}" wire:navigate class="app-button app-button-secondary">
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

        <form method="POST" action="{{ route('equipmentLoans.store') }}" class="app-stack">
            @csrf

            <section class="app-card">
                <div class="app-card-header">
                    <h2 class="app-card-title">Pessoa responsável</h2>
                    <p class="app-card-description">Se o CPF já estiver cadastrado, os dados de contato serão atualizados.</p>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                    <div class="space-y-2 sm:col-span-2">
                        <label for="loanee_name" class="app-label">Nome completo<span class="app-required">*</span></label>
                        <input id="loanee_name" name="loanee_name" type="text" maxlength="255" value="{{ old('loanee_name') }}" class="app-input" required autofocus>
                    </div>

                    <div class="space-y-2">
                        <label for="loanee_cpf" class="app-label">CPF<span class="app-required">*</span></label>
                        <input id="loanee_cpf" name="loanee_cpf" type="text" inputmode="numeric" maxlength="14" value="{{ old('loanee_cpf') }}" placeholder="000.000.000-00" class="app-input" required>
                    </div>

                    <div class="space-y-2">
                        <label for="loanee_phone" class="app-label">Telefone<span class="app-required">*</span></label>
                        <input id="loanee_phone" name="loanee_phone" type="tel" maxlength="255" value="{{ old('loanee_phone') }}" class="app-input" required>
                    </div>
                </div>
            </section>

            <section class="app-card">
                <div class="app-card-header">
                    <h2 class="app-card-title">Período do empréstimo</h2>
                    <p class="app-card-description">A devolução prevista deve ser posterior ao início do empréstimo.</p>
                </div>

                <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                    <div class="space-y-2">
                        <label for="loaned_at" class="app-label">Data do empréstimo<span class="app-required">*</span></label>
                        <input id="loaned_at" name="loaned_at" type="text" inputmode="numeric" maxlength="16" placeholder="00/00/0000 00:00" data-date-mask="datetime" value="{{ old('loaned_at', now()->format('d/m/Y H:i')) }}" class="app-input" required>
                    </div>

                    <div class="space-y-2">
                        <label for="due_at" class="app-label">Devolução prevista<span class="app-required">*</span></label>
                        <input id="due_at" name="due_at" type="text" inputmode="numeric" maxlength="16" placeholder="00/00/0000 00:00" data-date-mask="datetime" value="{{ old('due_at') }}" class="app-input" required>
                    </div>
                </div>
            </section>

            <section class="app-card" data-equipment-selector>
                <div class="app-card-header">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                        <div>
                            <h2 class="app-card-title">Equipamentos</h2>
                            <p class="app-card-description">Selecione um ou mais equipamentos e informe as quantidades.</p>
                        </div>

                        <div class="w-full lg:max-w-md">
                            <label for="equipment-search" class="app-label">Buscar equipamento</label>
                            <div class="relative mt-2">
                                <flux:icon.magnifying-glass class="pointer-events-none absolute start-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" />
                                <input id="equipment-search" type="search" placeholder="Nome, patrimônio ou descrição" class="app-input ps-9" data-equipment-search>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="divide-y divide-zinc-200 dark:divide-zinc-800" data-equipment-list>
                    @forelse ($equipments as $equipment)
                        @php
                            $oldItem = collect(old('items', []))->firstWhere('equipment_id', $equipment->id);
                            $isAvailable = $equipment->available_quantity > 0;
                        @endphp
                        <div
                            class="grid gap-4 p-5 sm:grid-cols-[auto_1fr_9rem] sm:items-center sm:p-6"
                            data-equipment-row
                            data-search-value="{{ Str::lower($equipment->name.' '.$equipment->asset_number.' '.$equipment->description) }}"
                        >
                            <input
                                id="equipment-{{ $equipment->id }}"
                                name="items[{{ $equipment->id }}][selected]"
                                type="checkbox"
                                value="1"
                                class="size-4 rounded border-zinc-300 text-red-700 focus:ring-red-500 dark:border-zinc-700 dark:bg-zinc-900"
                                data-equipment-checkbox
                                @checked($oldItem || false)
                                @disabled(! $isAvailable)
                            >
                            <input type="hidden" name="items[{{ $equipment->id }}][equipment_id]" value="{{ $equipment->id }}">

                            <label for="equipment-{{ $equipment->id }}" class="min-w-0 {{ $isAvailable ? 'cursor-pointer' : 'cursor-not-allowed opacity-60' }}">
                                <span class="block font-semibold text-zinc-950 dark:text-white">{{ $equipment->name }}</span>
                                <span class="mt-1 block text-sm text-zinc-500 dark:text-zinc-400">
                                    Patrimônio {{ $equipment->asset_number }} · {{ $equipment->description }}
                                </span>
                                <span class="mt-2 inline-flex app-badge {{ $isAvailable ? 'app-badge-contacted' : 'app-badge-inactive' }}">
                                    {{ $equipment->available_quantity }} disponível(is)
                                </span>
                            </label>

                            <div class="space-y-2">
                                <label for="quantity-{{ $equipment->id }}" class="app-label">Quantidade</label>
                                <input
                                    id="quantity-{{ $equipment->id }}"
                                    name="items[{{ $equipment->id }}][quantity]"
                                    type="number"
                                    min="1"
                                    max="{{ $equipment->available_quantity }}"
                                    step="1"
                                    value="{{ $oldItem['quantity'] ?? 1 }}"
                                    class="app-input"
                                    data-equipment-quantity
                                    disabled
                                >
                            </div>
                        </div>
                    @empty
                        <div class="px-6 py-12 text-center">
                            <div class="text-sm font-semibold text-zinc-950 dark:text-white">Nenhum equipamento cadastrado</div>
                            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Cadastre equipamentos antes de realizar um empréstimo.</p>
                            <a href="{{ route('equipments.create') }}" wire:navigate class="app-button app-button-primary mt-4">Cadastrar equipamento</a>
                        </div>
                    @endforelse

                    <div class="hidden px-6 py-10 text-center text-sm text-zinc-500 dark:text-zinc-400" data-equipment-empty-search>
                        Nenhum equipamento corresponde à busca.
                    </div>
                </div>
            </section>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('equipmentLoans.index') }}" wire:navigate class="app-button app-button-secondary">Cancelar</a>
                <button type="submit" class="app-button app-button-primary" @disabled($equipments->isEmpty())>
                    <flux:icon.check class="size-4" />
                    Registrar empréstimo
                </button>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('livewire:navigated', initializeEquipmentSelector);
        document.addEventListener('DOMContentLoaded', initializeEquipmentSelector);
        // Também roda na hora: ao chegar pela navegação do sistema (wire:navigate) os eventos acima podem já ter disparado.
        initializeEquipmentSelector();

        function initializeEquipmentSelector() {
            const selector = document.querySelector('[data-equipment-selector]');

            if (!selector || selector.dataset.initialized) {
                return;
            }

            selector.dataset.initialized = 'true';
            const rows = [...selector.querySelectorAll('[data-equipment-row]')];
            const search = selector.querySelector('[data-equipment-search]');
            const emptySearch = selector.querySelector('[data-equipment-empty-search]');

            rows.forEach((row) => {
                const checkbox = row.querySelector('[data-equipment-checkbox]');
                const quantity = row.querySelector('[data-equipment-quantity]');
                const synchronizeQuantity = () => {
                    quantity.disabled = !checkbox.checked;
                    quantity.required = checkbox.checked;
                };

                checkbox.addEventListener('change', synchronizeQuantity);
                synchronizeQuantity();
            });

            search?.addEventListener('input', () => {
                const term = search.value.trim().toLocaleLowerCase('pt-BR');
                let visibleRows = 0;

                rows.forEach((row) => {
                    const visible = row.dataset.searchValue.includes(term);
                    row.classList.toggle('hidden', !visible);
                    visibleRows += visible ? 1 : 0;
                });

                emptySearch?.classList.toggle('hidden', visibleRows !== 0);
            });
        }
    </script>
</x-layouts::app>
