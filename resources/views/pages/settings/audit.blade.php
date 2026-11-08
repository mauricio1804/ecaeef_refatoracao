<x-layouts::app :title="__('settings.Audit')">
    <section class="app-shell app-stack">
        @include('partials.settings-heading')

        <x-pages::settings.layout
            :heading="__('settings.Audit')"
            subheading="Histórico de quem criou, alterou ou excluiu registros de alunos e fichas."
            content-class="max-w-4xl"
        >
            <form method="GET" action="{{ route('audit.index') }}" class="flex flex-col gap-2 sm:flex-row">
                <label for="audit-type" class="sr-only">Tipo de registro</label>
                <select id="audit-type" name="type" class="app-input">
                    <option value="">Todos os registros</option>
                    @foreach (\App\Models\AuditLog::MODEL_LABELS as $value => $label)
                        <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                    @endforeach
                </select>

                <label for="audit-event" class="sr-only">Ação</label>
                <select id="audit-event" name="event" class="app-input">
                    <option value="">Todas as ações</option>
                    @foreach (\App\Models\AuditLog::EVENTS as $value => $label)
                        <option value="{{ $value }}" @selected($event === $value)>{{ $label }}</option>
                    @endforeach
                </select>

                <button type="submit" class="app-button app-button-secondary">
                    <flux:icon.funnel class="size-4" />
                    Filtrar
                </button>
            </form>

            <div class="mt-6 space-y-3">
                @forelse ($logs as $log)
                    <details class="group rounded-lg border border-zinc-200 p-4 dark:border-zinc-800">
                        <summary class="flex cursor-pointer list-none flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span @class([
                                        'app-badge',
                                        'app-badge-contacted' => $log->event === 'created',
                                        'app-badge-danger' => $log->event === 'updated',
                                        'app-badge-pending' => $log->event === 'deleted',
                                    ])>{{ $log->eventLabel() }}</span>
                                    <span class="font-medium text-zinc-950 dark:text-white">{{ $log->modelLabel() }} #{{ $log->auditable_id }}</span>
                                </div>
                                <div class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                                    {{ $log->user?->name ?? 'Sistema' }} · {{ $log->created_at->format('d/m/Y H:i:s') }}
                                    @if ($log->ip_address)
                                        · IP {{ $log->ip_address }}
                                    @endif
                                </div>
                            </div>

                            <span class="inline-flex size-8 shrink-0 items-center justify-center self-start rounded-lg border border-zinc-200 text-zinc-600 transition group-open:rotate-180 dark:border-zinc-700 dark:text-zinc-300 sm:self-center">
                                <flux:icon.chevron-down class="size-4" />
                            </span>
                        </summary>

                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">
                                    <tr>
                                        <th class="py-2 pe-4">Campo</th>
                                        <th class="py-2 pe-4">Antes</th>
                                        <th class="py-2">Depois</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                                    @foreach (array_unique([...array_keys($log->old_values ?? []), ...array_keys($log->new_values ?? [])]) as $field)
                                        <tr>
                                            <td class="py-2 pe-4 font-mono text-xs text-zinc-600 dark:text-zinc-400">{{ $field }}</td>
                                            <td class="py-2 pe-4 break-all text-zinc-700 dark:text-zinc-300">{{ is_scalar($log->old_values[$field] ?? null) ? $log->old_values[$field] : '—' }}</td>
                                            <td class="py-2 break-all text-zinc-950 dark:text-white">{{ is_scalar($log->new_values[$field] ?? null) ? $log->new_values[$field] : '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                @empty
                    <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
                        <p class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Nenhum registro de auditoria encontrado.</p>
                    </div>
                @endforelse
            </div>

            @if ($logs->hasPages())
                <div class="mt-6">
                    {{ $logs->links() }}
                </div>
            @endif
        </x-pages::settings.layout>
    </section>
</x-layouts::app>
