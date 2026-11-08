<x-layouts::app :title="__('Sheet')">
    <div class="app-shell app-stack max-w-6xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Ficha do aluno</div>
                <h1 class="app-title">{{ $sheet->student->name }}</h1>
                <p class="app-subtitle">
                    Documento {{ $sheet->student->document_number }}. Acompanhe avaliações, registros diários e informações clínicas em um só lugar.
                </p>
            </div>

            <div class="app-actions">
                <a href="{{ route('students.index') }}" wire:navigate class="app-button app-button-secondary">
                    <flux:icon.arrow-left class="size-4" />
                    {{ __('Back to list') }}
                </a>
                <a href="{{ route('assessments.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                    <flux:icon.clipboard-document-check class="size-4" />
                    {{ __('Avaliações') }}
                </a>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('dailyRecords.create', $sheet) }}" wire:navigate class="app-button app-button-primary">
                        <flux:icon.plus class="size-4" />
                        {{ __('Avaliação Diária') }}
                    </a>
                    <a href="{{ route('treinamentos.create', $sheet) }}" wire:navigate class="app-button app-button-primary">
                        <flux:icon.plus class="size-4" />
                        {{ __('Treinamento') }}
                    </a>
                </div>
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

        <div class="grid gap-4 md:grid-cols-3">
            <div class="app-metric">
                <div class="app-metric-label">E-mail</div>
                <div class="app-metric-value break-words">{{ $sheet->student->email }}</div>
            </div>
            <div class="app-metric">
                <div class="app-metric-label">Telefone</div>
                <div class="app-metric-value">{{ $sheet->student->phone }}</div>
            </div>
            <div class="app-metric">
                <div class="app-metric-label">Treinamentos</div>
                <div class="app-metric-value">{{ $sheet->trainingPrograms->count() }}</div>
            </div>
        </div>

        <nav class="flex gap-1 overflow-x-auto border-b border-zinc-200 dark:border-zinc-800" aria-label="Seções da ficha">
            @foreach ([
                'daily-records' => ['label' => 'Avaliações diárias', 'count' => $sheet->dailyRecords->count()],
                'trainings' => ['label' => 'Treinamentos', 'count' => $sheet->trainingPrograms->count()],
                'attendance' => ['label' => 'Atendimentos', 'count' => $attendance->total()],
            ] as $tabKey => $tabItem)
                <a
                    href="{{ route('sheets.index', ['sheet' => $sheet, 'tab' => $tabKey]) }}"
                    wire:navigate
                    @if ($tab === $tabKey) aria-current="page" @endif
                    @class([
                        'inline-flex items-center gap-2 whitespace-nowrap border-b-2 px-4 py-3 text-sm font-semibold transition',
                        'border-red-700 text-red-800 dark:border-red-400 dark:text-red-300' => $tab === $tabKey,
                        'border-transparent text-zinc-500 hover:border-zinc-300 hover:text-zinc-800 dark:text-zinc-400 dark:hover:border-zinc-700 dark:hover:text-zinc-200' => $tab !== $tabKey,
                    ])
                >
                    {{ $tabItem['label'] }}
                    <span class="app-badge app-badge-pending">{{ $tabItem['count'] }}</span>
                </a>
            @endforeach
        </nav>

        @if ($tab === 'daily-records')

        <div class="app-card">
            <div class="app-card-header">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="app-card-title">Avaliações diárias</h2>
                        <p class="app-card-description">Histórico de indicadores coletados antes ou após atendimentos.</p>
                    </div>
                    <a href="{{ route('dailyRecords.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                        Ver registros
                    </a>
                </div>
            </div>

            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @forelse ($sheet->dailyRecords as $dailyRecord)
                    <details class="group px-5 py-4 sm:px-6">
                        <summary class="flex cursor-pointer list-none flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <div class="font-semibold text-zinc-950 dark:text-white">
                                    Avaliação de {{ $dailyRecord->created_at->format('d/m/Y H:i') }}
                                </div>
                                <div class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                                    PSE {{ $dailyRecord->pse }} · PA {{ $dailyRecord->systolic_pressure }}/{{ $dailyRecord->diastolic_pressure }} · FC máx {{ $dailyRecord->max_heart_rate }} · FC repouso {{ $dailyRecord->resting_heart_rate }}
                                </div>
                            </div>

                            <span class="inline-flex size-9 items-center justify-center self-start rounded-lg border border-zinc-200 bg-white text-zinc-600 transition group-open:rotate-180 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-300 sm:self-center">
                                <flux:icon.chevron-down class="size-4" />
                            </span>
                        </summary>

                        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                            <div class="app-metric">
                                <div class="app-metric-label">PSE</div>
                                <div class="app-metric-value">{{ $dailyRecord->pse }}</div>
                            </div>
                            <div class="app-metric">
                                <div class="app-metric-label">Sistólica</div>
                                <div class="app-metric-value">{{ $dailyRecord->systolic_pressure }}</div>
                            </div>
                            <div class="app-metric">
                                <div class="app-metric-label">Diastólica</div>
                                <div class="app-metric-value">{{ $dailyRecord->diastolic_pressure }}</div>
                            </div>
                            <div class="app-metric">
                                <div class="app-metric-label">FC máxima</div>
                                <div class="app-metric-value">{{ $dailyRecord->max_heart_rate }}</div>
                            </div>
                            <div class="app-metric">
                                <div class="app-metric-label">FC repouso</div>
                                <div class="app-metric-value">{{ $dailyRecord->resting_heart_rate }}</div>
                            </div>
                        </div>

                        <div class="mt-4 rounded-lg bg-zinc-50 p-4 text-sm leading-6 text-zinc-700 dark:bg-zinc-950 dark:text-zinc-300">
                            {{ $dailyRecord->comment ?: 'Sem comentário.' }}
                        </div>

                        <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:justify-end">
                            <a href="{{ route('dailyRecords.edit', [$sheet, $dailyRecord]) }}" wire:navigate class="app-button app-button-secondary">
                                <flux:icon.pencil-square class="size-4" />
                                {{ __('Editar') }}
                            </a>

                            <form action="{{ route('dailyRecords.destroy', [$sheet, $dailyRecord]) }}" method="POST" onsubmit="return confirm('{{ __('Confirm delete?') }}');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="app-button app-button-danger w-full sm:w-auto">
                                    <flux:icon.trash class="size-4" />
                                    {{ __('Deletar') }}
                                </button>
                            </form>
                        </div>
                    </details>
                @empty
                    <div class="px-6 py-12 text-center">
                        <div class="text-sm font-semibold text-zinc-950 dark:text-white">Nenhuma avaliação diária cadastrada</div>
                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Crie o primeiro registro diário para acompanhar a evolução do aluno.</p>
                    </div>
                @endforelse
            </div>
        </div>
        @elseif ($tab === 'attendance')
            @include('sheets.partials.attendance')
        @else
        <div class="app-card">
            <div class="app-card-header">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="app-card-title">Treinamentos</h2>
                        <p class="app-card-description">Fichas de treino criadas para o aluno.</p>
                    </div>
                    <a href="{{ route('treinamentos.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                        Ver treinamentos
                    </a>
                </div>
            </div>

            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @include('treinamentos.partials.list')
            </div>
        </div>
        @endif
    </div>
</x-layouts::app>
