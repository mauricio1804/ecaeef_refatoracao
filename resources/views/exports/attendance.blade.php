<x-pdf.layout title="Relatório de frequência" :subtitle="'Período: '.$report->periodLabel().' · Professor responsável: '.$sheet->user?->name" :student="$sheet->student">
    <h2>Resumo</h2>

    <table class="summary">
        <tr>
            <td><div class="value">{{ $report->totals[\App\Models\Appointment::STATUS_PRESENT] }}</div>Presenças</td>
            <td><div class="value">{{ $report->totals[\App\Models\Appointment::STATUS_ABSENT] }}</div>Faltas</td>
            <td><div class="value">{{ $report->totals[\App\Models\Appointment::STATUS_JUSTIFIED_ABSENCE] }}</div>Faltas justificadas</td>
            <td>
                <div class="value">{{ $report->attendanceRate() === null ? '—' : number_format($report->attendanceRate(), 1, ',', '.').'%' }}</div>
                Frequência
            </td>
        </tr>
    </table>

    <h2>Atendimentos realizados ({{ $report->total() }})</h2>

    @if ($report->total() === 0)
        <div class="empty">Nenhum atendimento com presença registrada neste período.</div>
    @else
        <table>
            <thead>
                <tr>
                    <th style="width: 14%;">Data</th>
                    <th style="width: 9%;">Horário</th>
                    <th style="width: 15%;">Tipo</th>
                    <th style="width: 17%;">Situação</th>
                    <th>Observação do atendimento</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report->occurrences as $occurrence)
                    <tr class="avoid-break">
                        <td>{{ $occurrence->appointment_date->format('d/m/Y') }}</td>
                        <td>{{ $occurrence->appointment->start_at->format('H:i') }}</td>
                        <td>{{ $categories[$occurrence->appointment->category] ?? '—' }}</td>
                        <td>
                            <span class="badge badge-{{ \App\Support\AttendanceReport::badgeClass($occurrence->status) }}">
                                {{ $statuses[$occurrence->status] }}
                            </span>
                        </td>
                        <td>
                            {{ $occurrence->appointment->comment }}
                            @if ($occurrence->note)
                                <br><strong>Justificativa:</strong> {{ $occurrence->note }}
                            @endif
                            @if ($occurrence->rescheduledAppointment)
                                <br><strong>Reagendado para:</strong> {{ $occurrence->rescheduledAppointment->start_at->format('d/m/Y H:i') }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-pdf.layout>
