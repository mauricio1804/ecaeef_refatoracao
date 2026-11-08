@php
    $isEditing = isset($treinamento);
    $exerciseRows = old('exercises');

    if ($exerciseRows === null && $isEditing) {
        $exerciseRows = $treinamento->trainingProgramExercises
            ->map(fn ($programExercise) => [
                'name' => $programExercise->exercise?->name,
                'series' => $programExercise->series,
                'intensity' => $programExercise->intensity,
                'repetition_number' => $programExercise->repetition_number,
                'time_interval' => $programExercise->time_interval,
            ])
            ->values()
            ->all();
    }

    $exerciseRows ??= [];
@endphp

@if ($errors->any())
    <div class="app-alert-error">
        <ul class="list-disc space-y-1 ps-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ $action }}" class="app-stack" data-training-form>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">Dados do treinamento</h2>
            <p class="app-card-description">
                Informe o período da ficha e uma observação curta para orientar o acompanhamento.
            </p>
        </div>

        <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
            <div class="space-y-2 sm:col-span-2">
                <label for="comment" class="app-label">Observações importantes</label>
                <textarea
                    id="comment"
                    name="comment"
                    rows="3"
                    maxlength="300"
                    class="app-input"
                >{{ old('comment', $isEditing ? $treinamento->comment : '') }}</textarea>
            </div>

            <div class="space-y-2">
                <label for="started_at" class="app-label">
                    Data de início<span class="app-required">*</span>
                </label>
                <input
                    id="started_at"
                    name="started_at"
                    type="text"
                    inputmode="numeric"
                    maxlength="10"
                    placeholder="00/00/0000"
                    data-date-mask
                    value="{{ old('started_at', $isEditing ? $treinamento->started_at?->format('d/m/Y') : '') }}"
                    class="app-input"
                    required
                >
            </div>

            <div class="space-y-2">
                <label for="ended_at" class="app-label">
                    Previsão de término<span class="app-required">*</span>
                </label>
                <input
                    id="ended_at"
                    name="ended_at"
                    type="text"
                    inputmode="numeric"
                    maxlength="10"
                    placeholder="00/00/0000"
                    data-date-mask
                    value="{{ old('ended_at', $isEditing ? $treinamento->ended_at?->format('d/m/Y') : '') }}"
                    class="app-input"
                    required
                >
            </div>
        </div>
    </div>

    <div class="app-card">
        <div class="app-card-header">
            <h2 class="app-card-title">Exercícios</h2>
            <p class="app-card-description">
                Adicione cada exercício com séries, intensidade, repetições e intervalo em segundos.
            </p>
        </div>

        <div class="space-y-5 p-5 sm:p-6">
            <div class="grid gap-4 lg:grid-cols-5">
                <div class="space-y-2 lg:col-span-2">
                    <label for="exercise_name_input" class="app-label">Exercício</label>
                    <input id="exercise_name_input" type="text" maxlength="255" class="app-input" placeholder="Ex.: Caminhada">
                </div>

                <div class="space-y-2">
                    <label for="exercise_series_input" class="app-label">Séries</label>
                    <input id="exercise_series_input" type="number" min="1" class="app-input" placeholder="Ex.: 1">
                </div>

                <div class="space-y-2">
                    <label for="exercise_intensity_input" class="app-label">Intensidade</label>
                    <input id="exercise_intensity_input" type="number" min="0" max="100" class="app-input" placeholder="Ex.: 0">
                </div>

                <div class="space-y-2">
                    <label for="exercise_repetition_input" class="app-label">Repetições</label>
                    <input id="exercise_repetition_input" type="number" min="1" class="app-input" placeholder="Ex.: 1">
                </div>

                <div class="space-y-2 lg:col-span-2">
                    <label for="exercise_interval_input" class="app-label">Intervalo em segundos</label>
                    <input id="exercise_interval_input" type="number" min="0" class="app-input" placeholder="Ex.: 420">
                </div>

                <div class="flex items-end gap-2 lg:col-span-3">
                    <button type="button" class="app-button app-button-secondary" data-add-exercise>
                        <flux:icon.plus class="size-4" />
                        Adicionar exercício
                    </button>
                    <button type="button" class="app-button app-button-danger" data-remove-exercises>
                        <flux:icon.trash class="size-4" />
                        Remover selecionados
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto rounded-lg border border-zinc-200 dark:border-zinc-800">
                <table class="app-table">
                    <thead class="app-table-head">
                        <tr>
                            <th class="px-4 py-3">Selecionar</th>
                            <th class="px-4 py-3">Exercício</th>
                            <th class="px-4 py-3">Séries</th>
                            <th class="px-4 py-3">Intensidade</th>
                            <th class="px-4 py-3">Repetições</th>
                            <th class="px-4 py-3">Intervalo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800" data-exercises-body>
                        <tr data-empty-row>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                Nenhum exercício adicionado.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <a href="{{ route('treinamentos.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
            Cancelar
        </a>
        <button type="submit" class="app-button app-button-primary">
            <flux:icon.check class="size-4" />
            {{ $submitLabel }}
        </button>
    </div>
</form>

<script>
    (() => {
        const form = document.querySelector('[data-training-form]');
        if (!form) return;

        const body = form.querySelector('[data-exercises-body]');
        const emptyRow = form.querySelector('[data-empty-row]');
        const addButton = form.querySelector('[data-add-exercise]');
        const removeButton = form.querySelector('[data-remove-exercises]');
        const fields = {
            name: form.querySelector('#exercise_name_input'),
            series: form.querySelector('#exercise_series_input'),
            intensity: form.querySelector('#exercise_intensity_input'),
            repetition_number: form.querySelector('#exercise_repetition_input'),
            time_interval: form.querySelector('#exercise_interval_input'),
        };

        let nextIndex = 0;
        const initialRows = @json(array_values($exerciseRows));

        const toggleEmptyRow = () => {
            const hasRows = body.querySelectorAll('tr[data-exercise-row]').length > 0;
            emptyRow.classList.toggle('hidden', hasRows);
        };

        const appendExercise = (exercise) => {
            const index = nextIndex++;
            const row = document.createElement('tr');
            row.className = 'app-table-row';
            row.dataset.exerciseRow = 'true';
            row.innerHTML = `
                <td class="px-4 py-3">
                    <input type="checkbox" class="size-4 rounded border-zinc-300 text-red-700 focus:ring-accent dark:border-zinc-700 dark:bg-zinc-900">
                </td>
                <td class="min-w-56 px-4 py-3">
                    <input name="exercises[${index}][name]" type="text" maxlength="255" class="app-input" required>
                </td>
                <td class="min-w-28 px-4 py-3">
                    <input name="exercises[${index}][series]" type="number" min="1" class="app-input" required>
                </td>
                <td class="min-w-32 px-4 py-3">
                    <input name="exercises[${index}][intensity]" type="number" min="0" class="app-input" required>
                </td>
                <td class="min-w-32 px-4 py-3">
                    <input name="exercises[${index}][repetition_number]" type="number" min="1" class="app-input" required>
                </td>
                <td class="min-w-32 px-4 py-3">
                    <input name="exercises[${index}][time_interval]" type="number" min="0" class="app-input" required>
                </td>
            `;

            row.querySelector(`[name="exercises[${index}][name]"]`).value = exercise.name ?? '';
            row.querySelector(`[name="exercises[${index}][series]"]`).value = exercise.series ?? '';
            row.querySelector(`[name="exercises[${index}][intensity]"]`).value = exercise.intensity ?? '';
            row.querySelector(`[name="exercises[${index}][repetition_number]"]`).value = exercise.repetition_number ?? '';
            row.querySelector(`[name="exercises[${index}][time_interval]"]`).value = exercise.time_interval ?? '';

            body.appendChild(row);
            toggleEmptyRow();
        };

        const clearExerciseInputs = () => {
            Object.values(fields).forEach((field) => {
                field.value = '';
            });
            fields.name.focus();
        };

        addButton.addEventListener('click', () => {
            const exercise = {
                name: fields.name.value.trim(),
                series: fields.series.value,
                intensity: fields.intensity.value,
                repetition_number: fields.repetition_number.value,
                time_interval: fields.time_interval.value,
            };

            if (!exercise.name || !exercise.series || exercise.intensity === '' || !exercise.repetition_number || exercise.time_interval === '') {
                Object.values(fields).find((field) => !field.value.trim())?.focus();
                return;
            }

            appendExercise(exercise);
            clearExerciseInputs();
        });

        removeButton.addEventListener('click', () => {
            body.querySelectorAll('tr[data-exercise-row]').forEach((row) => {
                if (row.querySelector('input[type="checkbox"]').checked) {
                    row.remove();
                }
            });
            toggleEmptyRow();
        });

        initialRows.forEach((exercise) => appendExercise(exercise));
        toggleEmptyRow();
    })();
</script>
