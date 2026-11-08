<x-layouts::app :title="__('Students')">
    <div class="app-shell app-stack">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Cadastro</div>
                <h1 class="app-title">{{ __('Students') }}</h1>
                <p class="app-subtitle">
                    Consulte alunos cadastrados, encontre rapidamente por nome ou documento e abra a ficha de acompanhamento.
                </p>
            </div>

            <div class="app-actions">
                <a href="{{ route('students.spreadsheet', array_filter(['search' => $search])) }}" class="app-button app-button-secondary"
                    title="Todos os alunos da lista, em planilha (abre no Excel)">
                    <flux:icon.table-cells class="size-4" />
                    Planilha (Excel)
                </a>
                <a href="{{ route('students.pdf', array_filter(['search' => $search])) }}" class="app-button app-button-secondary"
                    title="Até {{ \App\Http\Controllers\ExportController::MAX_STUDENTS_PDF }} alunos por PDF">
                    <flux:icon.document-arrow-down class="size-4" />
                    Exportar PDF
                </a>
                <a href="{{ route('students.create') }}" wire:navigate class="app-button app-button-primary">
                    <flux:icon.plus class="size-4" />
                    {{ __('New Student') }}
                </a>
            </div>
        </div>

        @if (session('status'))
            <div class="app-alert-success">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->has('export'))
            <div class="app-alert-error">{{ $errors->first('export') }}</div>
        @endif

        <div class="app-card">
            <form
                id="student-deactivation-form"
                method="POST"
                action="{{ route('students.deactivate') }}"
                onsubmit="return confirm('Tem certeza que deseja desativar o(s) aluno(s) selecionado(s)?');"
            >
                @csrf
                @method('DELETE')
            </form>

            <div class="app-card-header">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h2 class="app-card-title">Alunos cadastrados</h2>
                        <p class="app-card-description">{{ $students->total() }} resultado(s) encontrado(s).</p>
                    </div>

                    <form method="GET" action="{{ route('students.index') }}" class="flex w-full flex-col gap-2 sm:flex-row lg:max-w-xl">
                        <label for="student-search" class="sr-only">Buscar aluno</label>
                        <input
                            id="student-search"
                            name="search"
                            value="{{ $search }}"
                            type="search"
                            placeholder="Buscar por nome, documento, e-mail ou telefone"
                            class="app-input"
                        >

                        <button type="submit" class="app-button app-button-secondary">
                            <flux:icon.magnifying-glass class="size-4" />
                            Buscar
                        </button>

                        <button
                            type="submit"
                            form="student-deactivation-form"
                            class="app-button app-button-danger"
                            data-deactivate-button
                            disabled
                        >
                            Desativar selecionado(s)
                        </button>

                        @if ($search !== '')
                            <a href="{{ route('students.index') }}" wire:navigate class="app-button app-button-secondary">
                                Limpar
                            </a>
                        @endif
                    </form>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="app-table">
                    <thead class="app-table-head">
                        <tr>
                            <th class="px-4 py-3">
                                <span class="sr-only">Selecionar</span>
                            </th>
                            <th class="px-6 py-3">Aluno</th>
                            <th class="px-4 py-3">Contato</th>
                            <th class="px-4 py-3">Documento</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-6 py-3 text-right">Ações</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($students as $student)
                            <tr class="app-table-row">
                                <td class="px-4 py-4">
                                    <input
                                        type="checkbox"
                                        name="student_ids[]"
                                        value="{{ $student->id }}"
                                        form="student-deactivation-form"
                                        data-student-selector
                                        aria-label="Selecionar {{ $student->name }}"
                                        class="size-4 rounded border-zinc-300 text-red-700 focus:ring-red-500 dark:border-zinc-700 dark:bg-zinc-900"
                                    >
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="flex size-10 shrink-0 items-center justify-center rounded-full bg-red-50 text-sm font-semibold text-red-900 ring-1 ring-red-200 dark:bg-red-950/40 dark:text-red-200 dark:ring-red-900/70">
                                            {{ strtoupper(substr($student->name, 0, 1)) }}
                                        </div>

                                        <div class="min-w-0">
                                            <div class="truncate font-semibold text-zinc-950 dark:text-white">
                                                {{ $student->name }}
                                            </div>
                                            <div class="truncate text-xs text-zinc-500 dark:text-zinc-400">
                                                {{ $student->occupation }}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                    <div class="max-w-xs truncate">{{ $student->email }}</div>
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $student->phone }}</div>
                                </td>

                                <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                    {{ $student->document_number }}
                                </td>

                                <td class="px-4 py-4">
                                    <span @class([
                                        'app-badge',
                                        'app-badge-success' => $student->is_active,
                                        'app-badge-inactive' => ! $student->is_active,
                                    ])>
                                        {{ $student->is_active ? 'Ativo' : 'Inativo' }}
                                    </span>
                                </td>

                                <td class="px-6 py-4">
                                    <div class="flex justify-end gap-2">
                                        <a href="{{ route('students.edit', $student) }}" wire:navigate class="app-button app-button-secondary">
                                            <flux:icon.pencil-square class="size-4" />
                                            Editar
                                        </a>

                                        <form action="{{ route('sheets.store') }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="student_id" value="{{ $student->id }}">

                                            <button type="submit" class="app-button app-button-primary">
                                                <flux:icon.clipboard-document-list class="size-4" />
                                                Ficha
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <div class="mx-auto max-w-sm">
                                        <div class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">
                                            Nenhum aluno encontrado
                                        </div>
                                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                                            Ajuste a busca ou cadastre um novo aluno para começar.
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="border-t border-zinc-200 px-5 py-4 dark:border-zinc-800">
                {{ $students->links() }}
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('change', (event) => {
            if (!event.target.matches('[data-student-selector]')) {
                return;
            }

            document.querySelector('[data-deactivate-button]').disabled = !document.querySelector('[data-student-selector]:checked');
        });
    </script>
</x-layouts::app>
