@php
    use App\Models\Estoque\Enums\EquipmentLoanStatus;

    $tabClasses = fn (bool $active) => $active
        ? 'border-red-700 text-red-800 dark:border-red-400 dark:text-red-300'
        : 'border-transparent text-zinc-500 hover:border-zinc-300 hover:text-zinc-800 dark:text-zinc-400 dark:hover:border-zinc-700 dark:hover:text-zinc-200';
@endphp

<x-layouts::app title="Empréstimos">
    <div class="app-shell app-stack max-w-6xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Estoque</div>
                <h1 class="app-title">Empréstimos</h1>
                <p class="app-subtitle">Acompanhe responsáveis, prazos e situações dos equipamentos emprestados.</p>
            </div>

            <div class="app-actions">
                <a href="{{ route('equipmentLoans.create') }}" wire:navigate class="app-button app-button-primary">
                    <flux:icon.plus class="size-4" />
                    Novo empréstimo
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="app-alert-success">{{ session('status') }}</div>
        @endif

        <nav class="flex gap-1 overflow-x-auto border-b border-zinc-200 dark:border-zinc-800" aria-label="Situação dos empréstimos">
            <a href="{{ route('equipmentLoans.index', ['tab' => 'open']) }}" wire:navigate
                class="inline-flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition {{ $tabClasses($tab === 'open') }}">
                Em aberto
                <span class="app-badge app-badge-pending">{{ $openCount }}</span>
            </a>
            <a href="{{ route('equipmentLoans.index', ['tab' => 'history']) }}" wire:navigate
                class="inline-flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition {{ $tabClasses($tab === 'history') }}">
                Histórico
                <span class="app-badge app-badge-success">{{ $historyCount }}</span>
            </a>
        </nav>

        <div class="app-card">
            <div class="app-card-header">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h2 class="app-card-title">{{ $tab === 'history' ? 'Histórico de empréstimos' : 'Empréstimos em aberto' }}</h2>
                        <p class="app-card-description">
                            {{ $loans->total() }} empréstimo(s) encontrado(s).
                            {{ $tab === 'history' ? 'Os devolvidos mais recentes aparecem primeiro.' : 'Os prazos mais próximos aparecem primeiro.' }}
                        </p>
                    </div>

                    <form method="GET" action="{{ route('equipmentLoans.index') }}" class="flex w-full flex-col gap-2 sm:flex-row lg:max-w-xl">
                        <input type="hidden" name="tab" value="{{ $tab }}">
                        <label for="loan-search" class="sr-only">Buscar empréstimo</label>
                        <input id="loan-search" name="search" value="{{ $search }}" type="search" placeholder="Responsável, CPF ou equipamento" class="app-input">
                        <button type="submit" class="app-button app-button-secondary">
                            <flux:icon.magnifying-glass class="size-4" />
                            Buscar
                        </button>
                        @if ($search !== '')
                            <a href="{{ route('equipmentLoans.index', ['tab' => $tab]) }}" wire:navigate class="app-button app-button-secondary">Limpar</a>
                        @endif
                    </form>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="app-table">
                    <thead class="app-table-head">
                        <tr>
                            <th class="px-6 py-3">Responsável</th>
                            <th class="px-4 py-3">Equipamentos</th>
                            <th class="px-4 py-3">Empréstimo</th>
                            <th class="px-4 py-3">Devolução prevista</th>
                            @if ($tab === 'history')
                                <th class="px-4 py-3">Devolvido em</th>
                                <th class="px-6 py-3">Registrado por</th>
                            @else
                                <th class="px-4 py-3">Situação</th>
                                <th class="px-6 py-3 text-right">Ações</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($loans as $loan)
                            @php
                                $overdue = $loan->status !== EquipmentLoanStatus::Returned && $loan->due_at->isPast();
                                $returnedLate = $loan->returned_at && $loan->returned_at->gt($loan->due_at);
                            @endphp
                            <tr class="app-table-row align-top">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-zinc-950 dark:text-white">{{ $loan->loanee->name }}</div>
                                    <div class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">CPF {{ $loan->loanee->cpf }}</div>
                                </td>
                                <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                    <ul class="space-y-1 text-sm">
                                        @foreach ($loan->items as $item)
                                            <li>
                                                {{ $item->quantity }}× {{ $item->equipment?->name ?? 'Equipamento removido' }}
                                                @if ($item->equipment?->trashed())
                                                    <span class="text-xs text-zinc-400">(excluído do estoque)</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-zinc-700 dark:text-zinc-300">{{ $loan->loaned_at->format('d/m/Y H:i') }}</td>
                                <td class="whitespace-nowrap px-4 py-4 text-zinc-700 dark:text-zinc-300">{{ $loan->due_at->format('d/m/Y H:i') }}</td>

                                @if ($tab === 'history')
                                    <td class="whitespace-nowrap px-4 py-4">
                                        <div class="text-zinc-700 dark:text-zinc-300">{{ $loan->returned_at?->format('d/m/Y H:i') ?? '—' }}</div>
                                        <span @class([
                                            'app-badge mt-1',
                                            'app-badge-success' => ! $returnedLate,
                                            'app-badge-danger' => $returnedLate,
                                        ])>{{ $returnedLate ? 'Com atraso' : 'No prazo' }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-zinc-700 dark:text-zinc-300">{{ $loan->registeredBy?->name ?? '—' }}</td>
                                @else
                                    <td class="px-4 py-4">
                                        <span @class([
                                            'app-badge',
                                            'app-badge-pending' => ! $overdue,
                                            'app-badge-danger' => $overdue,
                                        ])>
                                            @if ($overdue)
                                                Atrasado
                                            @elseif ($loan->status === EquipmentLoanStatus::PartiallyReturned)
                                                Devolvido parcialmente
                                            @else
                                                Em aberto
                                            @endif
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex justify-end">
                                            <form method="POST" action="{{ route('equipmentLoans.return', $loan) }}" onsubmit="return confirm('Confirmar a devolução de todos os equipamentos deste empréstimo?');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="app-button app-button-primary">
                                                    <flux:icon.arrow-uturn-left class="size-4" />
                                                    Confirmar devolução
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <div class="text-sm font-semibold text-zinc-950 dark:text-white">
                                        {{ $tab === 'history' ? 'Nenhum empréstimo devolvido encontrado' : 'Nenhum empréstimo em aberto' }}
                                    </div>
                                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                                        {{ $tab === 'history' ? 'Os empréstimos aparecem aqui depois que a devolução é confirmada.' : 'Os empréstimos registrados aparecerão aqui até serem devolvidos.' }}
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($loans->hasPages())
                <div class="border-t border-zinc-200 px-6 py-4 dark:border-zinc-800">{{ $loans->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts::app>
