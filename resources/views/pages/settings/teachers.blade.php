<x-layouts::app title="Professores">
    <section class="app-shell app-stack">
        @include('partials.settings-heading')

        <x-pages::settings.layout
            heading="Professores"
            subheading="Cadastre professores que poderão acessar o sistema."
        >
            @if (session('status'))
                <div class="app-alert-success mb-6" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="app-alert-error mb-6" role="alert">
                    <ul class="list-disc space-y-1 ps-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('teachers.store') }}" class="mt-6 space-y-6">
                @csrf

                <flux:input
                    name="name"
                    label="Nome"
                    :value="old('name')"
                    type="text"
                    required
                    autofocus
                    autocomplete="name"
                />

                <flux:input
                    name="email"
                    label="E-mail"
                    :value="old('email')"
                    type="email"
                    required
                    autocomplete="email"
                />

                <flux:input
                    name="document_number"
                    label="Documento"
                    :value="old('document_number')"
                    type="text"
                    required
                    autocomplete="off"
                />

                <flux:input
                    name="phone"
                    label="Telefone"
                    :value="old('phone')"
                    type="tel"
                    required
                    autocomplete="tel"
                />

                <flux:input
                    name="date_birth"
                    label="Data de nascimento"
                    :value="old('date_birth')"
                    type="text"
                    inputmode="numeric"
                    maxlength="10"
                    placeholder="00/00/0000"
                    data-date-mask
                    required
                    autocomplete="bday"
                />

                <div class="space-y-2">
                    <label for="role" class="app-label">Perfil de acesso<span class="app-required">*</span></label>
                    <select id="role" name="role" class="app-input" required>
                        @foreach (\App\Models\User::roles() as $value => $label)
                            <option value="{{ $value }}" @selected(old('role', \App\Models\User::ROLE_TEACHER) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">Administradores veem todas as fichas e gerenciam professores.</p>
                </div>

                <flux:input
                    name="password"
                    label="Senha"
                    type="password"
                    required
                    autocomplete="new-password"
                    viewable
                />

                <flux:input
                    name="password_confirmation"
                    label="Confirmar senha"
                    type="password"
                    required
                    autocomplete="new-password"
                    viewable
                />

                <div class="flex justify-end">
                    <flux:button type="submit" variant="primary" data-test="create-teacher-button">
                        Cadastrar professor
                    </flux:button>
                </div>
            </form>

            <div class="mt-10 border-t border-zinc-200 pt-6 dark:border-zinc-800">
                <h3 class="text-base font-semibold text-zinc-950 dark:text-white">Professores cadastrados</h3>

                <div class="mt-4 space-y-3">
                    @forelse ($teachers as $teacher)
                        <div @class([
                            'rounded-lg border border-zinc-200 p-4 dark:border-zinc-800',
                            'bg-zinc-50 dark:bg-zinc-950' => ! $teacher->isActive(),
                        ])>
                            <div class="flex flex-wrap items-center gap-2">
                                <span @class(['font-medium text-zinc-950 dark:text-white', 'opacity-60' => ! $teacher->isActive()])>{{ $teacher->name }}</span>
                                @if ($teacher->isAdmin())
                                    <span class="app-badge app-badge-pending">Administrador</span>
                                @endif
                                @unless ($teacher->isActive())
                                    <span class="app-badge app-badge-inactive">Desativado em {{ $teacher->deactivated_at->format('d/m/Y') }}</span>
                                @endunless
                            </div>
                            <div class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $teacher->email }}</div>

                            @if ($teacher->is(auth()->user()))
                                <p class="mt-3 text-xs text-zinc-500 dark:text-zinc-400">Esta é a sua conta. Somente outro administrador pode alterar o seu perfil.</p>
                            @else
                                <form method="POST" action="{{ route('teachers.role.update', ['user' => $teacher, 'page' => $teachers->currentPage()]) }}"
                                    class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center">
                                    @csrf
                                    @method('PATCH')
                                    <label for="role-{{ $teacher->id }}" class="text-sm text-zinc-600 dark:text-zinc-300">Perfil</label>
                                    <select id="role-{{ $teacher->id }}" name="role" class="app-input sm:max-w-48">
                                        @foreach (\App\Models\User::roles() as $value => $label)
                                            <option value="{{ $value }}" @selected($teacher->role === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="app-button app-button-secondary"
                                        onclick="return confirm('Alterar o perfil de ' + @js($teacher->name) + '? Administradores podem cadastrar professores, transferir alunos e ver a auditoria.');">
                                        Salvar perfil
                                    </button>
                                </form>

                                @if ($teacher->isActive())
                                    <form method="POST" action="{{ route('teachers.deactivate', ['user' => $teacher, 'page' => $teachers->currentPage()]) }}" class="mt-2"
                                        onsubmit="return confirm('Desativar a conta de ' + @js($teacher->name) + '? A pessoa não conseguirá mais entrar no sistema, mas o histórico e os alunos vinculados são mantidos.');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="app-button app-button-danger">
                                            <flux:icon.no-symbol class="size-4" />
                                            Desativar conta
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('teachers.activate', ['user' => $teacher, 'page' => $teachers->currentPage()]) }}" class="mt-2">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="app-button app-button-primary">
                                            <flux:icon.arrow-path class="size-4" />
                                            Reativar conta
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">Nenhum professor cadastrado.</p>
                    @endforelse
                </div>

                @if ($teachers->hasPages())
                    <div class="mt-5">
                        {{ $teachers->links() }}
                    </div>
                @endif
            </div>
        </x-pages::settings.layout>
    </section>
</x-layouts::app>
