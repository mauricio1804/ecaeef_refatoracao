<x-layouts::app :title="__('Lista de espera')">
    <div class="app-shell app-stack max-w-6xl">
        <div class="app-header">
            <div>
                <div class="app-eyebrow">Atendimento</div>
                <h1 class="app-title">Lista de espera</h1>
                <p class="app-subtitle">
                    Organize pessoas aguardando contato por prioridade, telefone e observações.
                </p>
            </div>

            <div class="app-actions">
                <a href="{{ route('waitingLists.create') }}" wire:navigate class="app-button app-button-primary">
                    <flux:icon.plus class="size-4" />
                    Novo registro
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

        <div class="app-alert-error hidden" role="alert" data-whatsapp-error></div>

        <nav class="flex gap-1 overflow-x-auto border-b border-zinc-200 dark:border-zinc-800" aria-label="Situação da lista de espera">
            <a
                href="{{ route('waitingLists.index', ['tab' => 'pending']) }}"
                wire:navigate
                @class([
                    'inline-flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition',
                    'border-red-700 text-red-800 dark:border-red-400 dark:text-red-300' => $tab === 'pending',
                    'border-transparent text-zinc-500 hover:border-zinc-300 hover:text-zinc-800 dark:text-zinc-400 dark:hover:border-zinc-700 dark:hover:text-zinc-200' => $tab !== 'pending',
                ])
            >
                Não contatados
                <span class="app-badge app-badge-pending">{{ $pendingCount }}</span>
            </a>

            <a
                href="{{ route('waitingLists.index', ['tab' => 'contacted']) }}"
                wire:navigate
                @class([
                    'inline-flex items-center gap-2 border-b-2 px-4 py-3 text-sm font-semibold transition',
                    'border-red-700 text-red-800 dark:border-red-400 dark:text-red-300' => $tab === 'contacted',
                    'border-transparent text-zinc-500 hover:border-zinc-300 hover:text-zinc-800 dark:text-zinc-400 dark:hover:border-zinc-700 dark:hover:text-zinc-200' => $tab !== 'contacted',
                ])
            >
                Contatados
                <span class="app-badge app-badge-contacted">{{ $contactedCount }}</span>
            </a>
        </nav>

        <div class="app-card">
            @if ($tab === 'pending')
            <form id="waiting-list-contact-form" method="POST" action="{{ route('waitingLists.markSelectedAsContacted') }}">
                @csrf
                @method('PATCH')
            </form>
            @endif

            <div class="app-card-header">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h2 class="app-card-title">{{ $tab === 'pending' ? 'Pessoas não contatadas' : 'Pessoas contatadas' }}</h2>
                        <p class="app-card-description">{{ $waitingLists->total() }} pessoa(s) nesta visualização.</p>
                    </div>

                    <form method="GET" action="{{ route('waitingLists.index') }}" class="flex w-full flex-col gap-2 sm:flex-row lg:max-w-2xl">
                        <input type="hidden" name="tab" value="{{ $tab }}">
                        <label for="waiting-list-search" class="sr-only">Buscar pessoa</label>
                        <input
                            id="waiting-list-search"
                            name="search"
                            value="{{ $search }}"
                            type="search"
                            placeholder="Buscar por nome ou telefone"
                            class="app-input"
                        >

                        <button type="submit" class="app-button app-button-secondary">
                            <flux:icon.magnifying-glass class="size-4" />
                            Buscar
                        </button>

                        @if ($tab === 'pending')
                        <button
                            type="submit"
                            form="waiting-list-contact-form"
                            class="app-button app-button-primary"
                            data-contact-button
                            disabled
                        >
                            <flux:icon.phone class="size-4" />
                            Contatar
                        </button>
                        @endif

                        @if ($search !== '')
                            <a href="{{ route('waitingLists.index', ['tab' => $tab]) }}" wire:navigate class="app-button app-button-secondary">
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
                            @if ($tab === 'pending')
                            <th class="px-4 py-3">
                                <span class="sr-only">Selecionar</span>
                            </th>
                            @endif
                            <th class="px-6 py-3">Prioridade</th>
                            <th class="px-4 py-3">Nome</th>
                            <th class="px-4 py-3">Telefone</th>
                            <th class="px-4 py-3">Último contato</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Outro contato</th>
                            <th class="px-6 py-3 text-right">Ações</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse ($waitingLists as $waitingList)
                            <tr class="app-table-row align-top">
                                @if ($tab === 'pending')
                                <td class="px-4 py-4">
                                    <input
                                        type="checkbox"
                                        name="waiting_list_ids[]"
                                        value="{{ $waitingList->id }}"
                                        form="waiting-list-contact-form"
                                        data-waiting-list-selector
                                        aria-label="Selecionar {{ $waitingList->name }}"
                                        class="size-4 rounded border-zinc-300 text-red-700 focus:ring-red-500 dark:border-zinc-700 dark:bg-zinc-900"
                                    >
                                </td>
                                @endif
                                <td class="px-6 py-4">
                                    <span class="app-badge app-badge-success">
                                        {{ $waitingList->priority }}
                                    </span>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-semibold text-zinc-950 dark:text-white">{{ $waitingList->name }}</div>
                                    @if ($waitingList->comment)
                                        <div class="mt-1 max-w-md text-sm leading-6 text-zinc-500 dark:text-zinc-400">
                                            {{ $waitingList->comment }}
                                        </div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                    {{ $waitingList->phone }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                    {{ $waitingList->contacted_at?->format('d/m/Y H:i') ?? 'Sem contato' }}
                                </td>
                                <td class="px-4 py-4">
                                    <span @class([
                                        'app-badge',
                                        'app-badge-contacted' => $waitingList->contacted_at,
                                        'app-badge-pending' => ! $waitingList->contacted_at,
                                    ])>
                                        {{ $waitingList->contacted_at ? 'Contatado' : 'Pendente' }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                    {{ $waitingList->other_contact ?: 'Não informado' }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-end gap-2">
                                        @if ($waitingList->other_contact)
                                            <button
                                                type="button"
                                                class="app-button bg-emerald-600 text-white hover:bg-emerald-700 focus-visible:outline-emerald-600 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                                                aria-label="Abrir WhatsApp de {{ $waitingList->name }}"
                                                title="Contatar pelo WhatsApp"
                                                data-open-whatsapp-choice
                                                data-waiting-list-id="{{ $waitingList->id }}"
                                                data-person-name="{{ $waitingList->name }}"
                                                data-primary-contact="{{ $waitingList->phone }}"
                                                data-other-contact="{{ $waitingList->other_contact }}"
                                            >
                                                <x-icons.whatsapp class="size-4" />
                                                WhatsApp
                                            </button>
                                        @else
                                            <form method="POST" action="{{ route('waitingLists.contactViaWhatsApp') }}" data-whatsapp-form>
                                                @csrf
                                                <input type="hidden" name="waiting_list_id" value="{{ $waitingList->id }}">
                                                <input type="hidden" name="contact_source" value="phone">
                                                <button
                                                    type="submit"
                                                    class="app-button bg-emerald-600 text-white hover:bg-emerald-700 focus-visible:outline-emerald-600 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                                                    aria-label="Abrir WhatsApp de {{ $waitingList->name }}"
                                                    title="Contatar pelo WhatsApp"
                                                >
                                                    <x-icons.whatsapp class="size-4" />
                                                    WhatsApp
                                                </button>
                                            </form>
                                        @endif

                                        <a href="{{ route('waitingLists.edit', $waitingList) }}" wire:navigate class="app-button app-button-secondary">
                                            <flux:icon.pencil-square class="size-4" />
                                            Editar
                                        </a>

                                        <form action="{{ route('waitingLists.destroy', $waitingList) }}" method="POST" onsubmit="return confirm('{{ __('Confirm delete?') }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="app-button app-button-danger">
                                                <flux:icon.trash class="size-4" />
                                                Excluir
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $tab === 'pending' ? 8 : 7 }}" class="px-6 py-12 text-center">
                                    <div class="text-sm font-semibold text-zinc-950 dark:text-white">
                                        {{ $tab === 'pending' ? 'Nenhuma pessoa aguardando contato' : 'Nenhuma pessoa contatada' }}
                                    </div>
                                    <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                                        {{ $tab === 'pending' ? 'Novos registros aparecerão nesta aba.' : 'As pessoas marcadas como contatadas aparecerão aqui.' }}
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($waitingLists->hasPages())
                <div class="border-t border-zinc-200 px-5 py-4 dark:border-zinc-800 sm:px-6">
                    {{ $waitingLists->links() }}
                </div>
            @endif
        </div>

        <dialog id="whatsapp-contact-dialog"
            class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-xl bg-transparent p-0 backdrop:bg-zinc-950/55 dark:backdrop:bg-black/70">
            <form method="POST" action="{{ route('waitingLists.contactViaWhatsApp') }}" class="app-card" data-whatsapp-form>
                @csrf
                <input type="hidden" name="waiting_list_id" data-whatsapp-waiting-list-id>

                <div class="app-card-header flex items-start justify-between gap-4">
                    <div>
                        <h2 class="app-card-title">Escolher contato do WhatsApp</h2>
                        <p class="app-card-description" data-whatsapp-person-name></p>
                    </div>
                    <button type="button" class="app-button app-button-secondary min-h-9 px-3"
                        data-close-whatsapp-choice aria-label="Fechar">
                        <flux:icon.x-mark class="size-4" />
                    </button>
                </div>

                <div class="space-y-3 p-5 sm:p-6">
                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-zinc-200 p-4 transition hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">
                        <input type="radio" name="contact_source" value="phone" checked
                            class="mt-0.5 size-4 border-zinc-300 text-emerald-600 focus:ring-emerald-500">
                        <span>
                            <span class="block font-medium text-zinc-950 dark:text-white">Telefone principal</span>
                            <span class="mt-1 block text-sm text-zinc-500 dark:text-zinc-400" data-whatsapp-primary-contact></span>
                        </span>
                    </label>

                    <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-zinc-200 p-4 transition hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">
                        <input type="radio" name="contact_source" value="other_contact"
                            class="mt-0.5 size-4 border-zinc-300 text-emerald-600 focus:ring-emerald-500">
                        <span>
                            <span class="block font-medium text-zinc-950 dark:text-white">Outro contato</span>
                            <span class="mt-1 block text-sm text-zinc-500 dark:text-zinc-400" data-whatsapp-other-contact></span>
                        </span>
                    </label>
                </div>

                <div class="flex justify-end border-t border-zinc-200 p-5 dark:border-zinc-800 sm:px-6">
                    <button type="submit" class="app-button bg-emerald-600 text-white hover:bg-emerald-700 dark:bg-emerald-600 dark:hover:bg-emerald-500">
                        <x-icons.whatsapp class="size-4" />
                        Abrir WhatsApp
                    </button>
                </div>
            </form>
        </dialog>
    </div>

    <script>
        // wire:navigate (troca de aba, busca, paginação) executa este script de novo no mesmo documento.
        // Sem esta trava, cada visita somava outro tratador: o segundo tinha a nova janela bloqueada
        // pelo navegador e abria o WhatsApp na própria aba do sistema.
        if (!window.waitingListHandlersRegistered) {
            window.waitingListHandlersRegistered = true;

            document.addEventListener('submit', async (event) => {
                const form = event.target.closest('[data-whatsapp-form]');

                if (!form) {
                    return;
                }

                event.preventDefault();

                const errorAlert = document.querySelector('[data-whatsapp-error]');
                const whatsappWindow = window.open('about:blank', '_blank');

                if (whatsappWindow) {
                    whatsappWindow.opener = null;
                }

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    const payload = await response.json();

                    if (!response.ok) {
                        const message = Object.values(payload.errors ?? {}).flat()[0]
                            ?? 'Não foi possível abrir o WhatsApp para este contato.';
                        throw new Error(message);
                    }

                    errorAlert?.classList.add('hidden');
                    document.querySelector('#whatsapp-contact-dialog')?.close();

                    if (whatsappWindow) {
                        whatsappWindow.location.replace(payload.url);
                    } else {
                        window.location.href = payload.url;
                    }
                } catch (error) {
                    whatsappWindow?.close();

                    if (errorAlert) {
                        errorAlert.textContent = error.message;
                        errorAlert.classList.remove('hidden');
                        errorAlert.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }
            });

            document.addEventListener('click', (event) => {
                const dialog = document.querySelector('#whatsapp-contact-dialog');
                const openButton = event.target.closest('[data-open-whatsapp-choice]');

                if (openButton && dialog) {
                    dialog.querySelector('[data-whatsapp-waiting-list-id]').value = openButton.dataset.waitingListId;
                    dialog.querySelector('[data-whatsapp-person-name]').textContent = openButton.dataset.personName;
                    dialog.querySelector('[data-whatsapp-primary-contact]').textContent = openButton.dataset.primaryContact;
                    dialog.querySelector('[data-whatsapp-other-contact]').textContent = openButton.dataset.otherContact;
                    dialog.querySelector('[name="contact_source"][value="phone"]').checked = true;
                    dialog.showModal();
                    return;
                }

                if (event.target.closest('[data-close-whatsapp-choice]')) {
                    dialog?.close();
                }
            });

            document.addEventListener('change', (event) => {
                if (!event.target.matches('[data-waiting-list-selector]')) {
                    return;
                }

                document.querySelector('[data-contact-button]').disabled = !document.querySelector('[data-waiting-list-selector]:checked');
            });
        }
    </script>
</x-layouts::app>
