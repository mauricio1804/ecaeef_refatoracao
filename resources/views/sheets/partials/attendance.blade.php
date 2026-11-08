@php
    $filters = array_filter(['from' => request('from'), 'to' => request('to')]);
@endphp

<div class="app-card">
    <div class="app-card-header">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h2 class="app-card-title">Atendimentos realizados</h2>
                <p class="app-card-description">
                    Presenças e faltas registradas no calendário · {{ $attendance->periodLabel() }}.
                </p>
            </div>

            <form method="GET" action="{{ route('sheets.index', $sheet) }}" class="flex flex-col gap-2 sm:flex-row sm:items-end">
                <input type="hidden" name="tab" value="attendance">

                <div class="space-y-1">
                    <label for="attendance-from" class="app-label">De</label>
                    <input id="attendance-from" name="from" type="text" inputmode="numeric" maxlength="10" placeholder="00/00/0000" data-date-mask value="{{ request('from') }}" class="app-input sm:w-36">
                </div>

                <div class="space-y-1">
                    <label for="attendance-to" class="app-label">Até</label>
                    <input id="attendance-to" name="to" type="text" inputmode="numeric" maxlength="10" placeholder="00/00/0000" data-date-mask value="{{ request('to') }}" class="app-input sm:w-36">
                </div>

                <button type="submit" class="app-button app-button-secondary">
                    <flux:icon.funnel class="size-4" />
                    Filtrar
                </button>

                <a href="{{ route('sheets.attendance.pdf', [$sheet, ...$filters]) }}" class="app-button app-button-primary">
                    <flux:icon.document-arrow-down class="size-4" />
                    Exportar PDF
                </a>
            </form>
        </div>
    </div>

    <div class="grid gap-4 p-5 sm:grid-cols-4 sm:p-6">
        <div class="app-metric">
            <div class="app-metric-label">Presenças</div>
            <div class="app-metric-value">{{ $attendance->totals[\App\Models\Appointment::STATUS_PRESENT] }}</div>
        </div>
        <div class="app-metric">
            <div class="app-metric-label">Faltas</div>
            <div class="app-metric-value">{{ $attendance->totals[\App\Models\Appointment::STATUS_ABSENT] }}</div>
        </div>
        <div class="app-metric">
            <div class="app-metric-label">Faltas justificadas</div>
            <div class="app-metric-value">{{ $attendance->totals[\App\Models\Appointment::STATUS_JUSTIFIED_ABSENCE] }}</div>
        </div>
        <div class="app-metric">
            <div class="app-metric-label">Frequência</div>
            <div class="app-metric-value">
                {{ $attendance->attendanceRate() === null ? '—' : number_format($attendance->attendanceRate(), 1, ',', '.').'%' }}
            </div>
        </div>
    </div>

    @if ($attendance->total() === 0)
        <div class="border-t border-zinc-200 px-6 py-12 text-center dark:border-zinc-800">
            <div class="text-sm font-semibold text-zinc-950 dark:text-white">Nenhum atendimento com presença registrada</div>
            <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Marque presença ou falta nos atendimentos do calendário para vê-los aqui.</p>
        </div>
    @else
        <div class="overflow-x-auto border-t border-zinc-200 dark:border-zinc-800">
            <table class="app-table">
                <thead class="app-table-head">
                    <tr>
                        <th class="px-6 py-3">Data</th>
                        <th class="px-4 py-3">Horário</th>
                        <th class="px-4 py-3">Tipo</th>
                        <th class="px-4 py-3">Situação</th>
                        <th class="px-4 py-3">Observação</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                    @foreach ($attendance->occurrences as $occurrence)
                        <tr class="app-table-row">
                            <td class="px-6 py-4 font-semibold text-zinc-950 dark:text-white">{{ $occurrence->appointment_date->format('d/m/Y') }}</td>
                            <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">{{ $occurrence->appointment->start_at->format('H:i') }}</td>
                            <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">{{ $categories[$occurrence->appointment->category] ?? '—' }}</td>
                            <td class="px-4 py-4">
                                <span @class([
                                    'app-badge',
                                    'app-badge-contacted' => $occurrence->status === \App\Models\Appointment::STATUS_PRESENT,
                                    'app-badge-pending' => $occurrence->status === \App\Models\Appointment::STATUS_ABSENT,
                                    'app-badge-danger' => $occurrence->status === \App\Models\Appointment::STATUS_JUSTIFIED_ABSENCE,
                                ])>{{ $statuses[$occurrence->status] }}</span>
                            </td>
                            <td class="px-4 py-4 text-zinc-700 dark:text-zinc-300">
                                {{ $occurrence->appointment->comment }}
                                @if ($occurrence->note)
                                    <div class="mt-1 text-xs"><span class="font-semibold">Justificativa:</span> {{ $occurrence->note }}</div>
                                @endif
                                @if ($occurrence->rescheduledAppointment)
                                    <div class="mt-1 text-xs"><span class="font-semibold">Reagendado para:</span> {{ $occurrence->rescheduledAppointment->start_at->format('d/m/Y H:i') }}</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
