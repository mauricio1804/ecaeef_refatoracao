<x-layouts::app :title="__('Avaliações Diárias')">
    <div class="app-shell app-stack max-w-6xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Acompanhamento diário</div>
                <h1 class="app-title">Avaliações diárias</h1>
                <p class="app-subtitle">
                    Registros da ficha de {{ $sheet->student->name }} com sinais vitais, percepção de esforço e observações.
                </p>
            </div>

            <div class="app-actions">
                <a href="{{ route('sheets.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                    <flux:icon.arrow-left class="size-4" />
                    Voltar para ficha
                </a>
                <a href="{{ route('dailyRecords.create', $sheet) }}" wire:navigate class="app-button app-button-primary">
                    <flux:icon.plus class="size-4" />
                    Novo registro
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

        <div class="app-card">
            <div class="app-card-header">
                <h2 class="app-card-title">Histórico de registros</h2>
                <p class="app-card-description">{{ $sheet->dailyRecords->count() }} registro(s) encontrados.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="app-table">
                    <thead class="app-table-head">
                        <tr>
                            <th class="px-6 py-3">Data</th>
                            <th class="px-4 py-3">PSE</th>
                            <th class="px-4 py-3">Pressão arterial</th>
                            <th class="px-4 py-3">Frequência cardíaca</th>
                            <th class="px-4 py-3">Comentário</th>
                            <th class="px-6 py-3 text-right">Ações</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($sheet->dailyRecords as $dailyRecord)
                            <tr class="app-table-row">
                                <td class="px-6 py-4 font-semibold text-zinc-950 dark:text-white">
                                    {{ $dailyRecord->created_at->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                    {{ $dailyRecord->pse }}
                                </td>
                                <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                    {{ $dailyRecord->systolic_pressure }}/{{ $dailyRecord->diastolic_pressure }}
                                </td>
                                <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                    Máx. {{ $dailyRecord->max_heart_rate }} · Rep. {{ $dailyRecord->resting_heart_rate }}
                                </td>
                                <td class="px-4 py-4 text-zinc-600 dark:text-zinc-400">
                                    <div class="max-w-xs truncate">{{ $dailyRecord->comment ?: 'Sem comentário.' }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('dailyRecords.edit', [$sheet, $dailyRecord]) }}" wire:navigate class="app-button app-button-secondary">
                                            <flux:icon.pencil-square class="size-4" />
                                            Editar
                                        </a>

                                        <form action="{{ route('dailyRecords.destroy', [$sheet, $dailyRecord]) }}" method="POST" onsubmit="return confirm('{{ __('Confirm delete?') }}');">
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
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <div class="text-sm font-semibold text-zinc-950 dark:text-white">Nenhum registro diário cadastrado</div>
                                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Adicione uma avaliação diária para iniciar o acompanhamento.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts::app>
