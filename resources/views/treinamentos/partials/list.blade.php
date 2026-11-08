@forelse ($sheet->trainingPrograms as $trainingProgram)
    <details class="group px-5 py-4 sm:px-6">
        <summary class="flex cursor-pointer list-none flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="font-semibold text-zinc-950 dark:text-white">
                    {{ $trainingProgram->started_at?->format('d/m/Y') }} até {{ $trainingProgram->ended_at?->format('d/m/Y') }}
                </div>
                <div class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                    {{ $trainingProgram->trainingProgramExercises->count() }} exercício(s)
                    @if ($trainingProgram->comment)
                        · {{ $trainingProgram->comment }}
                    @endif
                </div>
            </div>

            <span class="inline-flex size-9 items-center justify-center self-start rounded-lg border border-zinc-200 bg-white text-zinc-600 transition group-open:rotate-180 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-300 sm:self-center">
                <flux:icon.chevron-down class="size-4" />
            </span>
        </summary>

        <div class="mt-4 overflow-x-auto">
            <table class="app-table">
                <thead class="app-table-head">
                    <tr>
                        <th class="px-6 py-3">Exercício</th>
                        <th class="px-4 py-3">Séries</th>
                        <th class="px-4 py-3">Intensidade</th>
                        <th class="px-4 py-3">Repetições</th>
                        <th class="px-4 py-3">Intervalo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @foreach ($trainingProgram->trainingProgramExercises as $programExercise)
                        <tr class="app-table-row">
                            <td class="px-6 py-4 font-semibold text-zinc-950 dark:text-white">
                                {{ $programExercise->exercise->name }}
                            </td>
                            <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                {{ $programExercise->series }}
                            </td>
                            <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                {{ $programExercise->intensity }}
                            </td>
                            <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                {{ $programExercise->repetition_number }}
                            </td>
                            <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                {{ $programExercise->time_interval }} seg
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:justify-end">
            <a href="{{ route('treinamentos.edit', [$sheet, $trainingProgram]) }}" wire:navigate class="app-button app-button-secondary">
                <flux:icon.pencil-square class="size-4" />
                Editar
            </a>

            <form action="{{ route('treinamentos.destroy', [$sheet, $trainingProgram]) }}" method="POST" onsubmit="return confirm('{{ __('Confirm delete?') }}');">
                @csrf
                @method('DELETE')
                <button type="submit" class="app-button app-button-danger w-full sm:w-auto">
                    <flux:icon.trash class="size-4" />
                    Excluir
                </button>
            </form>
        </div>
    </details>
@empty
    <div class="px-6 py-12 text-center">
        <div class="mx-auto flex size-12 items-center justify-center rounded-lg bg-red-50 text-red-800 dark:bg-red-950/40 dark:text-red-200">
            <flux:icon.clipboard-document-list class="size-6" />
        </div>
        <div class="mt-4 text-sm font-semibold text-zinc-950 dark:text-white">
            Nenhum treinamento cadastrado
        </div>
        <p class="mx-auto mt-1 max-w-xl text-sm leading-6 text-zinc-500 dark:text-zinc-400">
            Crie a primeira ficha de treino para registrar exercícios, séries, intensidade e intervalos.
        </p>
    </div>
@endforelse
