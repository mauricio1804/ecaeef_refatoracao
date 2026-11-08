<x-layouts::app :title="__('Consultas')">
    <div class="app-shell app-stack max-w-6xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Questionário</div>
                <h1 class="app-title">Consultas médicas nos últimos 12 meses</h1>
                <p class="app-subtitle">
                    Registre especialidade, data aproximada e motivo das consultas de {{ $sheet->student->name }}.
                </p>
            </div>

            <div class="app-actions">
                <a href="{{ route('assessments.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                    <flux:icon.arrow-left class="size-4" />
                    {{ __('Voltar') }}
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

        <form
            method="POST"
            action="{{ $consultaEdicao ? route('consultasMedicas.update', [$sheet, $consultaEdicao]) : route('consultasMedicas.store', $sheet) }}"
            class="app-card"
        >
            @csrf
            @if ($consultaEdicao)
                @method('PUT')
            @endif

            <input name="idTreinamento" value="{{ $sheet->id }}" type="hidden">

            <div class="app-card-header">
                <h2 class="app-card-title">Cadastro de consulta</h2>
                <p class="app-card-description">
                    Use a data no formato dia/mês/ano. O motivo aparece na listagem para facilitar a revisão clínica.
                </p>
            </div>

            <div class="grid gap-4 p-5 sm:grid-cols-3 sm:p-6">
                <div class="space-y-2 sm:col-span-2">
                    <label for="especialidade" class="app-label">
                        Especialidade<span class="app-required">*</span>
                    </label>
                    <input
                        id="especialidade"
                        name="especialidade"
                        type="text"
                        maxlength="50"
                        value="{{ old('especialidade', $consultaEdicao->especialidade ?? '') }}"
                        class="app-input"
                        required
                    >
                </div>

                <div class="space-y-2">
                    <label for="data_aproximada" class="app-label">
                        Data aproximada<span class="app-required">*</span>
                    </label>
                    <input
                        id="data_aproximada"
                        name="data_aproximada"
                        type="text"
                        inputmode="numeric"
                        maxlength="10"
                        placeholder="00/00/0000"
                        data-date-mask
                        value="{{ old('data_aproximada', $consultaEdicao?->data_aproximada?->format('d/m/Y') ?? '') }}"
                        class="app-input"
                        required
                    >
                </div>

                <div class="space-y-2 sm:col-span-3">
                    <label for="motivo" class="app-label">
                        Motivo<span class="app-required">*</span>
                    </label>
                    <textarea
                        id="motivo"
                        name="motivo"
                        rows="4"
                        maxlength="500"
                        class="app-input"
                        required
                    >{{ old('motivo', $consultaEdicao->motivo ?? '') }}</textarea>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 p-5 dark:border-zinc-800 sm:flex-row sm:justify-end sm:p-6">
                @if ($consultaEdicao)
                    <a href="{{ route('consultasMedicas.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                        Cancelar edição
                    </a>
                @endif

                <button type="submit" class="app-button app-button-primary">
                    <flux:icon.check class="size-4" />
                    {{ $consultaEdicao ? 'Salvar alterações' : 'Adicionar' }}
                </button>
            </div>
        </form>

        <div class="app-card">
            <div class="app-card-header">
                <h2 class="app-card-title">Consultas cadastradas</h2>
                <p class="app-card-description">{{ $consultas->count() }} consulta(s) cadastrada(s) nesta ficha.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="app-table">
                    <thead class="app-table-head">
                        <tr>
                            <th class="px-6 py-3">Data aproximada</th>
                            <th class="px-4 py-3">Especialidade</th>
                            <th class="px-4 py-3">Motivo</th>
                            <th class="px-6 py-3 text-right">Ação</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($consultas as $consulta)
                            <tr class="app-table-row align-top">
                                <td class="whitespace-nowrap px-6 py-4 font-semibold text-zinc-950 dark:text-white">
                                    {{ $consulta->data_aproximada?->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                    {{ $consulta->especialidade }}
                                </td>
                                <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                    <div class="max-w-xl leading-6">
                                        {{ $consulta->motivo }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-end">
                                        <a href="{{ route('consultasMedicas.edit', [$sheet, $consulta]) }}" wire:navigate class="app-button app-button-secondary">
                                            <flux:icon.pencil-square class="size-4" />
                                            Editar
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center">
                                    <div class="text-sm font-semibold text-zinc-950 dark:text-white">
                                        Nenhuma consulta cadastrada
                                    </div>
                                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                                        Use o formulário acima para adicionar a primeira consulta médica.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts::app>
