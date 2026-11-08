<x-layouts::app :title="__('Exames Adicionais')">
    <div class="app-shell app-stack max-w-6xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Questionário</div>
                <h1 class="app-title">Exames Adicionais</h1>
                <p class="app-subtitle">
                    Registre exames como teste ergométrico, ECG, imagem, procedimento cirúrgico ou outros dados complementares de {{ $sheet->student->name }}.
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
            action="{{ $exameEdicao ? route('examesAdicionais.update', [$sheet, $exameEdicao]) : route('examesAdicionais.store', $sheet) }}"
            class="app-card"
        >
            @csrf
            @if ($exameEdicao)
                @method('PUT')
            @endif

            <input name="idTreinamento" value="{{ $sheet->id }}" type="hidden">

            <div class="app-card-header">
                <h2 class="app-card-title">Cadastro de exame</h2>
                <p class="app-card-description">
                    Preencha o tipo do exame, a data realizada e um resumo objetivo dos resultados principais.
                </p>
            </div>

            <div class="grid gap-4 p-5 sm:grid-cols-3 sm:p-6">
                <div class="space-y-2 sm:col-span-2">
                    <label for="tipo_do_exame" class="app-label">
                        Tipo do exame<span class="app-required">*</span>
                    </label>
                    <input
                        id="tipo_do_exame"
                        name="tipo_do_exame"
                        type="text"
                        maxlength="50"
                        value="{{ old('tipo_do_exame', $exameEdicao->tipo_do_exame ?? '') }}"
                        class="app-input"
                        required
                    >
                </div>

                <div class="space-y-2">
                    <label for="data_exame" class="app-label">
                        Data que foi realizado<span class="app-required">*</span>
                    </label>
                    <input
                        id="data_exame"
                        name="data_exame"
                        type="text"
                        inputmode="numeric"
                        maxlength="10"
                        placeholder="00/00/0000"
                        data-date-mask
                        value="{{ old('data_exame', $exameEdicao?->data_exame?->format('d/m/Y') ?? '') }}"
                        class="app-input"
                        required
                    >
                </div>

                <div class="space-y-2 sm:col-span-3">
                    <label for="resultados_principais" class="app-label">
                        Resultados principais<span class="app-required">*</span>
                    </label>
                    <textarea
                        id="resultados_principais"
                        name="resultados_principais"
                        rows="4"
                        maxlength="50"
                        class="app-input"
                        required
                    >{{ old('resultados_principais', $exameEdicao->resultados_principais ?? '') }}</textarea>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 p-5 dark:border-zinc-800 sm:flex-row sm:justify-end sm:p-6">
                @if ($exameEdicao)
                    <a href="{{ route('examesAdicionais.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                        Cancelar edição
                    </a>
                @endif

                <button type="submit" class="app-button app-button-primary">
                    <flux:icon.check class="size-4" />
                    {{ $exameEdicao ? 'Salvar alterações' : 'Adicionar' }}
                </button>
            </div>
        </form>

        <div class="app-card">
            <div class="app-card-header">
                <h2 class="app-card-title">Exames cadastrados</h2>
                <p class="app-card-description">{{ $exames->count() }} exame(s) cadastrado(s) nesta ficha.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="app-table">
                    <thead class="app-table-head">
                        <tr>
                            <th class="px-6 py-3">Tipo do exame</th>
                            <th class="px-4 py-3">Data</th>
                            <th class="px-4 py-3">Resultados principais</th>
                            <th class="px-6 py-3 text-right">Ação</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($exames as $exame)
                            <tr class="app-table-row align-top">
                                <td class="px-6 py-4 font-semibold text-zinc-950 dark:text-white">
                                    {{ $exame->tipo_do_exame }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                    {{ $exame->data_exame?->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                    <div class="max-w-xl leading-6">
                                        {{ $exame->resultados_principais }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-end">
                                        <a href="{{ route('examesAdicionais.edit', [$sheet, $exame]) }}" wire:navigate class="app-button app-button-secondary">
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
                                        Nenhum exame cadastrado
                                    </div>
                                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                                        Use o formulário acima para adicionar o primeiro exame adicional.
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
