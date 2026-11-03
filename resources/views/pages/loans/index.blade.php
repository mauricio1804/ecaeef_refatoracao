<section class="w-full">
    <div class="flex justify-between items-center mb-6">
        <div>
            <flux:heading size="xl">{{ __('Empréstimos de Equipamentos') }}</flux:heading>
            <flux:subheading>{{ __('Gerencie tomadores, empréstimos e devoluções de materiais.') }}</flux:subheading>
        </div>
        
        @if($tab === 'loans')
            <flux:button wire:click="createLoan()" variant="primary" icon="plus">{{ __('Novo Empréstimo') }}</flux:button>
        @else
            <flux:button wire:click="createLoanee()" variant="primary" icon="plus">{{ __('Cadastrar Tomador') }}</flux:button>
        @endif
    </div>

    <div class="flex items-center justify-between mb-6">
        <flux:radio.group wire:model.live="tab" variant="segmented">
            <flux:radio value="loans" icon="arrows-right-left">{{ __('Empréstimos') }}</flux:radio>
            <flux:radio value="loanees" icon="users">{{ __('Tomadores') }}</flux:radio>
        </flux:radio.group>

        <div class="w-72">
            <flux:input wire:model.live="search" placeholder="Pesquisar..." icon="magnifying-glass" size="sm" />
        </div>
    </div>

    <flux:error name="stock" class="mb-4" />

    @if ($tab === 'loans')
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Tomador') }}</flux:table.column>
                <flux:table.column>{{ __('Itens Emprestados') }}</flux:table.column>
                <flux:table.column>{{ __('Data Empréstimo') }}</flux:table.column>
                <flux:table.column>{{ __('Previsão Devolução') }}</flux:table.column>
                <flux:table.column align="center">{{ __('Status') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Ações') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($this->loans as $loan)
                    <flux:table.row :key="$loan->id">
                        <flux:table.cell font="medium">
                            <div>
                                <div class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $loan->loanee->name ?? '-' }}</div>
                                @if($loan->loanee?->contact)
                                    <div class="text-xs text-zinc-500">{{ $loan->loanee->contact }}</div>
                                @endif
                            </div>
                        </flux:table.cell>
                        <flux:table.cell>
                            <div class="flex flex-wrap gap-1">
                                @foreach($loan->items as $item)
                                    <flux:badge size="xs" variant="subtle" color="{{ $item->status->color() }}">
                                        {{ $item->quantity }}x {{ $item->equipment->name ?? 'Item' }}
                                    </flux:badge>
                                @endforeach
                            </div>
                        </flux:table.cell>
                        <flux:table.cell>
                            {{ $loan->loaned_at ? $loan->loaned_at->format('d/m/Y') : '-' }}
                        </flux:table.cell>
                        <flux:table.cell>
                            @if($loan->returns_at)
                                <span class="{{ $loan->isOverdue() ? 'text-red-500 font-semibold' : '' }}">
                                    {{ $loan->returns_at->format('d/m/Y') }}
                                </span>
                            @else
                                <span class="text-zinc-400">-</span>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell align="center">
                            @if($loan->isFullyReturned())
                                <flux:badge size="sm" color="green" variant="pill">{{ __('Devolvido') }}</flux:badge>
                            @elseif($loan->isOverdue())
                                <flux:badge size="sm" color="red" variant="pill">{{ __('Atrasado') }}</flux:badge>
                            @else
                                <flux:badge size="sm" color="blue" variant="pill">{{ __('Em Aberto') }}</flux:badge>
                            @endif
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-2">
                                <flux:button wire:click="viewLoan({{ $loan->id }})" variant="ghost" icon="eye" size="xs" title="Detalhes e Devolução" />
                                <flux:button wire:confirm="Excluir este registro de empréstimo?" wire:click="deleteLoan({{ $loan->id }})" variant="ghost" icon="trash" size="xs" color="danger" />
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>

        @if($this->loans->isEmpty())
            <div class="flex flex-col items-center justify-center p-12 border border-dashed border-zinc-200 rounded-lg mt-4 dark:border-zinc-700">
                <flux:icon icon="arrows-right-left" class="size-8 text-zinc-400 mb-2" />
                <flux:text variant="subtle">{{ __('Nenhum empréstimo encontrado.') }}</flux:text>
            </div>
        @endif

    @else
        <flux:table>
            <flux:table.columns>
                <flux:table.column>{{ __('Nome') }}</flux:table.column>
                <flux:table.column>{{ __('Documento') }}</flux:table.column>
                <flux:table.column>{{ __('Contato') }}</flux:table.column>
                <flux:table.column align="center">{{ __('Empréstimos Realizados') }}</flux:table.column>
                <flux:table.column align="end">{{ __('Ações') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @foreach ($this->loanees as $loanee)
                    <flux:table.row :key="$loanee->id">
                        <flux:table.cell font="medium">{{ $loanee->name }}</flux:table.cell>
                        <flux:table.cell>
                            <flux:badge variant="ghost" size="sm">{{ $loanee->document_number ?? '-' }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell>{{ $loanee->contact ?? '-' }}</flux:table.cell>
                        <flux:table.cell align="center">
                            <flux:badge size="sm" color="zinc" variant="subtle">{{ $loanee->loans_count }}</flux:badge>
                        </flux:table.cell>
                        <flux:table.cell align="end">
                            <div class="flex justify-end gap-2">
                                <flux:button wire:click="editLoanee({{ $loanee->id }})" variant="ghost" icon="pencil-square" size="xs" />
                                <flux:button wire:confirm="Excluir este tomador?" wire:click="deleteLoanee({{ $loanee->id }})" variant="ghost" icon="trash" size="xs" color="danger" />
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @endforeach
            </flux:table.rows>
        </flux:table>

        @if($this->loanees->isEmpty())
            <div class="flex flex-col items-center justify-center p-12 border border-dashed border-zinc-200 rounded-lg mt-4 dark:border-zinc-700">
                <flux:icon icon="users" class="size-8 text-zinc-400 mb-2" />
                <flux:text variant="subtle">{{ __('Nenhum tomador cadastrado.') }}</flux:text>
            </div>
        @endif
    @endif

    <!-- New Loan Modal -->
    <flux:modal name="loan-form" class="min-w-[600px]">
        <form wire:submit="saveLoan">
            <flux:heading size="lg">{{ __('Novo Empréstimo') }}</flux:heading>
            
            <div class="space-y-6 mt-6">
                <!-- Loanee Selection / Creation -->
                <div class="space-y-4">
                    <div class="flex justify-between items-center">
                        <flux:label>{{ __('Tomador / Solicitante') }}</flux:label>
                        <flux:button wire:click="toggleLoaneeCreation" variant="ghost" size="xs" color="{{ $isCreatingLoanee ? 'danger' : 'primary' }}">
                            {{ $isCreatingLoanee ? __('Selecionar Existente') : __('Novo Tomador') }}
                        </flux:button>
                    </div>

                    @if($isCreatingLoanee)
                        <div class="space-y-3 p-4 bg-zinc-50 dark:bg-zinc-800/50 rounded-lg border border-zinc-200 dark:border-zinc-700">
                            <flux:input wire:model="newLoaneeName" :label="__('Nome')" placeholder="Nome completo" required />
                            <div class="grid grid-cols-2 gap-3">
                                <flux:input wire:model="newLoaneeDocument" :label="__('CPF / Documento')" placeholder="Ex: 123.456.789-00" />
                                <flux:input wire:model="newLoaneeContact" :label="__('Contato / Telefone')" placeholder="Ex: (11) 98765-4321" />
                            </div>
                        </div>
                    @else
                        <flux:select wire:model="loanee_id" placeholder="Selecione o tomador..." required>
                            @foreach ($this->loanees as $loanee)
                                <flux:select.option :value="$loanee->id">{{ $loanee->name }} {{ $loanee->document_number ? "({$loanee->document_number})" : '' }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    @endif
                </div>

                <!-- Dates -->
                <div class="grid grid-cols-2 gap-4">
                    <flux:input type="date" wire:model="loaned_at" :label="__('Data do Empréstimo')" required />
                    <flux:input type="date" wire:model="returns_at" :label="__('Previsão de Devolução')" />
                </div>

                <!-- Items to loan -->
                <div class="space-y-3 border-t pt-4 dark:border-zinc-700">
                    <div class="flex justify-between items-center">
                        <flux:label>{{ __('Itens a Emprestar') }}</flux:label>
                        <flux:button wire:click="addLoanItem" variant="ghost" size="xs" icon="plus" color="primary">
                            {{ __('Adicionar Item') }}
                        </flux:button>
                    </div>

                    @foreach($loanItems as $index => $item)
                        <div class="flex items-center gap-3 p-3 bg-zinc-50 dark:bg-zinc-800/50 rounded-lg border border-zinc-200 dark:border-zinc-700">
                            <div class="flex-1">
                                <flux:select wire:model="loanItems.{{ $index }}.equipment_id" placeholder="Selecione o equipamento..." required>
                                    @foreach ($this->equipmentsList as $equipment)
                                        <flux:select.option :value="$equipment->id">{{ $equipment->name }} ({{ $equipment->asset_number ?? '-' }}) - {{ __('Estoque') }}: {{ $equipment->classes->sum('pivot.quantity') }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                            </div>
                            <div class="w-24">
                                <flux:input type="number" wire:model="loanItems.{{ $index }}.quantity" min="1" placeholder="Qtd" required />
                            </div>
                            @if(count($loanItems) > 1)
                                <flux:button wire:click="removeLoanItem({{ $index }})" variant="ghost" icon="trash" size="sm" color="danger" />
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex mt-8 gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Cancelar') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="primary" type="submit">{{ __('Salvar Empréstimo') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    <!-- Loan Details & Return Modal -->
    <flux:modal name="loan-details" class="min-w-[600px]">
        @if($selectedLoan)
            <div class="space-y-6">
                <div class="flex justify-between items-start">
                    <div>
                        <flux:heading size="lg">{{ __('Detalhes do Empréstimo') }}</flux:heading>
                        <flux:subheading>{{ __('Tomador:') }} {{ $selectedLoan->loanee->name ?? '-' }} ({{ $selectedLoan->loanee->contact ?? 'Sem contato' }})</flux:subheading>
                    </div>
                    @if(!$selectedLoan->isFullyReturned())
                        <flux:button wire:click="returnAllItems({{ $selectedLoan->id }})" variant="primary" size="sm" icon="check">
                            {{ __('Devolver Todos') }}
                        </flux:button>
                    @endif
                </div>

                <flux:error name="stock" />

                <div class="grid grid-cols-2 gap-4 p-4 bg-zinc-50 dark:bg-zinc-800/50 rounded-lg text-sm">
                    <div>
                        <span class="text-zinc-500">{{ __('Data Empréstimo:') }}</span>
                        <span class="font-medium ml-1">{{ $selectedLoan->loaned_at ? $selectedLoan->loaned_at->format('d/m/Y') : '-' }}</span>
                    </div>
                    <div>
                        <span class="text-zinc-500">{{ __('Previsão Devolução:') }}</span>
                        <span class="font-medium ml-1">{{ $selectedLoan->returns_at ? $selectedLoan->returns_at->format('d/m/Y') : '-' }}</span>
                    </div>
                </div>

                <div class="space-y-3">
                    <flux:heading size="sm">{{ __('Itens e Status de Devolução') }}</flux:heading>
                    
                    <div class="divide-y divide-zinc-200 dark:divide-zinc-700 border rounded-lg overflow-hidden dark:border-zinc-700">
                        @foreach($selectedLoan->items as $item)
                            <div class="p-3 flex items-center justify-between bg-white dark:bg-zinc-800">
                                <div>
                                    <div class="font-medium text-zinc-900 dark:text-zinc-100">{{ $item->equipment->name ?? '-' }}</div>
                                    <div class="text-xs text-zinc-500">
                                        Patrimônio: {{ $item->equipment->asset_number ?? '-' }} | Quantidade: {{ $item->quantity }}
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <flux:badge size="sm" color="{{ $item->status->color() }}">
                                        {{ $item->status->label() }}
                                    </flux:badge>
                                    <flux:dropdown position="bottom" align="end">
                                        <flux:button variant="ghost" icon="chevron-down" size="xs" />
                                        <flux:menu>
                                            <flux:menu.item wire:click="updateItemStatus({{ $item->id }}, 0)">{{ __('Marcar como Emprestado') }}</flux:menu.item>
                                            <flux:menu.item wire:click="updateItemStatus({{ $item->id }}, 1)">{{ __('Marcar como Devolvido') }}</flux:menu.item>
                                            <flux:menu.item wire:click="updateItemStatus({{ $item->id }}, 2)">{{ __('Marcar como Danificado') }}</flux:menu.item>
                                            <flux:menu.item wire:click="updateItemStatus({{ $item->id }}, 3)">{{ __('Marcar como Extraviado') }}</flux:menu.item>
                                        </flux:menu>
                                    </flux:dropdown>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-4">
                    <flux:modal.close>
                        <flux:button variant="ghost">{{ __('Fechar') }}</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        @endif
    </flux:modal>

    <!-- Loanee Modal -->
    <flux:modal name="loanee-form" class="min-w-[450px]">
        <form wire:submit="saveLoanee">
            <flux:heading size="lg">{{ $editingLoanee ? __('Editar Tomador') : __('Novo Tomador') }}</flux:heading>
            
            <div class="space-y-4 mt-6">
                <flux:input wire:model="loaneeName" :label="__('Nome')" placeholder="Nome completo" required />
                <flux:input wire:model="loaneeDocument" :label="__('CPF / Documento')" placeholder="Ex: 123.456.789-00" />
                <flux:input wire:model="loaneeContact" :label="__('Contato / Telefone / E-mail')" placeholder="Ex: (11) 98765-4321" />
            </div>

            <div class="flex mt-8 gap-2">
                <flux:spacer />
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Cancelar') }}</flux:button>
                </flux:modal.close>
                <flux:button variant="primary" type="submit">{{ __('Salvar') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
