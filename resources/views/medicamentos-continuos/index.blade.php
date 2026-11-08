<x-layouts::app :title="__('Medicamentos Contínuos')">
    <div class="app-shell app-stack max-w-6xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Questionário</div>
                <h1 class="app-title">Medicamentos Contínuos</h1>
                <p class="app-subtitle">
                    Cadastro e acompanhamento dos medicamentos em uso por {{ $sheet->student->name }}.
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
            action="{{ $medicamentoEdicao ? route('medicamentosContinuos.update', [$sheet, $medicamentoEdicao]) : route('medicamentosContinuos.store', $sheet) }}"
            class="app-card"
        >
            @csrf
            @if ($medicamentoEdicao)
                @method('PUT')
            @endif

            <input name="idTreinamento" value="{{ $sheet->id }}" type="hidden">

            <div class="app-card-header">
                <h2 class="app-card-title">Cadastro de Aluno - Medicamentos Contínuos</h2>
                <p class="app-card-description">
                    Preencha todos os campos. Cada campo aceita até 50 caracteres, seguindo a validação do formulário original.
                </p>
            </div>

            <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                <div class="space-y-2">
                    <label for="nome_comercial" class="app-label">
                        Nome Comercial do Medicamento<span class="app-required">*</span>
                    </label>
                    <input
                        id="nome_comercial"
                        name="nome_comercial"
                        type="text"
                        maxlength="50"
                        value="{{ old('nome_comercial', $medicamentoEdicao->nome_comercial ?? '') }}"
                        class="app-input"
                        required
                    >
                </div>

                <div class="space-y-2">
                    <label for="nome_cientifico" class="app-label">
                        Nome Científico do Medicamento<span class="app-required">*</span>
                    </label>
                    <input
                        id="nome_cientifico"
                        name="nome_cientifico"
                        type="text"
                        maxlength="50"
                        value="{{ old('nome_cientifico', $medicamentoEdicao->nome_cientifico ?? '') }}"
                        class="app-input"
                        required
                    >
                </div>

                <div class="space-y-2">
                    <label for="dosagem" class="app-label">
                        Dosagem<span class="app-required">*</span>
                    </label>
                    <input
                        id="dosagem"
                        name="dosagem"
                        type="text"
                        maxlength="50"
                        value="{{ old('dosagem', $medicamentoEdicao->dosagem ?? '') }}"
                        class="app-input"
                        required
                    >
                </div>

                <div class="space-y-2">
                    <label for="posologia" class="app-label">
                        Posologia<span class="app-required">*</span>
                    </label>
                    <input
                        id="posologia"
                        name="posologia"
                        type="text"
                        maxlength="50"
                        value="{{ old('posologia', $medicamentoEdicao->posologia ?? '') }}"
                        class="app-input"
                        required
                    >
                </div>

                <div class="space-y-2">
                    <label for="inicio" class="app-label">
                        Data de início<span class="app-required">*</span>
                    </label>
                    <input
                        id="inicio"
                        name="inicio"
                        type="text"
                        inputmode="numeric"
                        maxlength="10"
                        placeholder="00/00/0000"
                        data-date-mask
                        value="{{ old('inicio', $medicamentoEdicao?->inicio?->format('d/m/Y') ?? '') }}"
                        class="app-input"
                        required
                    >
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 p-5 dark:border-zinc-800 sm:flex-row sm:justify-end sm:p-6">
                @if ($medicamentoEdicao)
                    <a href="{{ route('medicamentosContinuos.index', $sheet) }}" wire:navigate class="app-button app-button-secondary">
                        Cancelar edição
                    </a>
                @endif

                <button type="submit" class="app-button app-button-primary">
                    <flux:icon.check class="size-4" />
                    {{ $medicamentoEdicao ? 'Salvar alterações' : 'Adicionar' }}
                </button>
            </div>
        </form>

        <div class="app-card">
            <div class="app-card-header">
                <h2 class="app-card-title">Medicamentos Cadastrados</h2>
                <p class="app-card-description">{{ $medicamentos->count() }} medicamento(s) cadastrado(s) nesta ficha.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="app-table">
                    <thead class="app-table-head">
                        <tr>
                            <th class="px-6 py-3">Nome Comercial</th>
                            <th class="px-4 py-3">Nome Científico</th>
                            <th class="px-4 py-3">Dosagem</th>
                            <th class="px-4 py-3">Posologia</th>
                            <th class="px-4 py-3">Data Início</th>
                            <th class="px-6 py-3 text-right">Ação</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($medicamentos as $medicamento)
                            <tr class="app-table-row">
                                <td class="px-6 py-4 font-semibold text-zinc-950 dark:text-white">
                                    {{ $medicamento->nome_comercial }}
                                </td>
                                <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                    {{ $medicamento->nome_cientifico }}
                                </td>
                                <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                    {{ $medicamento->dosagem }}
                                </td>
                                <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                    {{ $medicamento->posologia }}
                                </td>
                                <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                    {{ $medicamento->inicio?->format('d/m/Y') }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-end">
                                        <a href="{{ route('medicamentosContinuos.edit', [$sheet, $medicamento]) }}" wire:navigate class="app-button app-button-secondary">
                                            <flux:icon.pencil-square class="size-4" />
                                            Editar
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <div class="text-sm font-semibold text-zinc-950 dark:text-white">
                                        Nenhum medicamento cadastrado
                                    </div>
                                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                                        Use o formulário acima para adicionar o primeiro medicamento contínuo.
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
