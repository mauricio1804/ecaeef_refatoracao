<x-layouts::app :title="__('Avaliações')">
    <div class="app-shell app-stack max-w-6xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Questionários</div>
                <h1 class="app-title">Avaliações</h1>
                <p class="app-subtitle">
                    Selecione o questionário que deseja preencher para a ficha de {{ $sheet->student->name }}.
                </p>
            </div>

            <div class="app-actions">
                <a href="{{ route('sheets.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                    <flux:icon.arrow-left class="size-4" />
                    {{ __('Back to sheet') }}
                </a>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($questionnaires as $questionnaire)
                @php
                    $href = match ($questionnaire->name) {
                        'Avaliação Funcional' => route('avaliacao-funcional.show', [$sheet, $questionnaire]),
                        'Perfil Bioquímico' => route('perfil-bioquimico.show', [$sheet, $questionnaire]),
                        'Uso de Medicamentos Contínuos' => route('medicamentosContinuos.index', $sheet),
                        'Exames Adicionais' => route('examesAdicionais.index', $sheet),
                        'Quantas Consultas' => route('consultasMedicas.index', $sheet),
                        default => route('assessments.show', [$sheet, $questionnaire]),
                    };
                @endphp

                <div class="group app-card flex flex-col transition hover:-translate-y-0.5 hover:border-accent/35 hover:shadow-md dark:hover:border-accent/45">
                    <a href="{{ $href }}" wire:navigate class="flex-1 p-5">
                        <div class="flex min-h-24 items-start justify-between gap-4">
                            <div>
                                <h2 class="text-base font-semibold text-zinc-950 dark:text-white">
                                    {{ $questionnaire->name }}
                                </h2>
                                <p class="mt-2 text-sm leading-6 text-zinc-600 dark:text-zinc-400">
                                    Abrir formulário e revisar respostas salvas.
                                </p>
                            </div>

                            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-800 transition group-hover:bg-accent group-hover:text-white dark:bg-red-950/40 dark:text-red-200 dark:group-hover:bg-accent dark:group-hover:text-white">
                                <flux:icon.arrow-right class="size-5" />
                            </span>
                        </div>
                    </a>

                    <div class="flex items-center justify-between gap-3 border-t border-zinc-200 px-5 py-3 dark:border-zinc-800">
                        <span class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                            Questionário clínico
                        </span>

                        <a href="{{ route('assessments.pdf', [$sheet, $questionnaire]) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-red-800 hover:text-red-950 dark:text-red-300 dark:hover:text-red-200">
                            <flux:icon.document-arrow-down class="size-4" />
                            Exportar PDF
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts::app>
