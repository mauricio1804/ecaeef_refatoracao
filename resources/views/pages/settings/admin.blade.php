<x-layouts::app title="Admin">
    <section class="app-shell app-stack">
        @include('partials.settings-heading')

        <x-pages::settings.layout
            heading="Admin"
            subheading="Gerencie o professor responsável por cada aluno."
            content-class="max-w-4xl"
        >
            @if (session('status'))
                <div class="app-alert-success mb-6" role="status">
                    {{ session('status') }}
                </div>
            @endif

            <form method="GET" action="{{ route('admin.index') }}" class="flex flex-col gap-2 sm:flex-row">
                <label for="admin-student-search" class="sr-only">Buscar aluno por nome ou CPF</label>
                <input
                    id="admin-student-search"
                    name="search"
                    value="{{ $search }}"
                    type="search"
                    placeholder="Buscar por nome ou CPF"
                    class="app-input"
                >

                <button type="submit" class="app-button app-button-secondary">
                    <flux:icon.magnifying-glass class="size-4" />
                    Buscar
                </button>

                @if ($search !== '')
                    <a href="{{ route('admin.index') }}" wire:navigate class="app-button app-button-secondary">
                        Limpar
                    </a>
                @endif
            </form>

            <div class="mt-6 space-y-4">
                @forelse ($students as $student)
                    <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-800">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                            <div class="min-w-0">
                                <div class="truncate font-semibold text-zinc-950 dark:text-white">
                                    {{ $student->name }}
                                </div>
                                <div class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                                    CPF: {{ $student->document_number }}
                                </div>
                                <div class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                                    Professor atual: {{ $student->assignedSheet?->user?->name ?? 'Não atribuído' }}
                                </div>
                            </div>

                            <form
                                method="POST"
                                action="{{ route('admin.students.teacher.update', $student) }}"
                                class="flex w-full flex-col gap-2 sm:flex-row lg:max-w-xl"
                            >
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="search" value="{{ $search }}">
                                <input type="hidden" name="page" value="{{ $students->currentPage() }}">

                                <label for="teacher-{{ $student->id }}" class="sr-only">
                                    Professor de {{ $student->name }}
                                </label>
                                <select
                                    id="teacher-{{ $student->id }}"
                                    name="teacher_id"
                                    class="app-input"
                                    required
                                >
                                    <option value="" disabled @selected($student->assignedSheet === null)>
                                        Selecione um professor
                                    </option>
                                    @foreach ($teachers as $teacher)
                                        <option
                                            value="{{ $teacher->id }}"
                                            @selected($student->assignedSheet?->user_id === $teacher->id)
                                        >
                                            {{ $teacher->name }} ({{ $teacher->email }})
                                        </option>
                                    @endforeach
                                </select>

                                <button type="submit" class="app-button app-button-primary whitespace-nowrap">
                                    Trocar professor
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
                        <p class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Nenhum aluno encontrado.</p>
                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                            Tente buscar por outro nome ou CPF.
                        </p>
                    </div>
                @endforelse
            </div>

            @if ($students->hasPages())
                <div class="mt-6">
                    {{ $students->links() }}
                </div>
            @endif
        </x-pages::settings.layout>
    </section>
</x-layouts::app>
