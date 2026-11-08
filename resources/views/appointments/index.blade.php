<x-layouts::app :title="__('Calendário de atendimentos')">
    <div class="app-shell app-stack max-w-6xl">
        <div
            class="flex flex-col gap-3 border-b border-zinc-200 pb-5 dark:border-zinc-800 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <div class="app-eyebrow">Atendimento</div>
                <h1 class="mt-1 text-2xl font-medium text-zinc-800 dark:text-zinc-100">Agenda</h1>
                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">Clique em um dia para cadastrar um atendimento.
                </p>
            </div>

            <button type="button" class="app-button app-button-primary" data-open-appointment-dialog>
                <flux:icon.plus class="size-4" />
                Novo atendimento
            </button>
        </div>

        @if (session('status'))
        <div class="app-alert-success">{{ session('status') }}</div>
        @endif

        @foreach (['default', 'attendance'] as $bag)
        @if ($errors->getBag($bag)->any())
        <div class="app-alert-error">
            <ul class="list-disc space-y-1 ps-5">
                @foreach ($errors->getBag($bag)->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif
        @endforeach

        <section
            class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div
                class="grid grid-cols-1 gap-4 border-b border-zinc-200 px-4 py-5 dark:border-zinc-800 sm:grid-cols-[auto,1fr,auto] sm:items-center sm:px-6">
                <div class="flex items-center gap-1.5">
                    <a href="{{ route('appointments.index', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}"
                        wire:navigate
                        class="inline-flex size-9 items-center justify-center rounded border border-zinc-300 text-zinc-600 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800"
                        aria-label="Mês anterior">
                        <flux:icon.chevron-left class="size-4" />
                    </a>
                    <a href="{{ route('appointments.index', ['month' => now()->format('Y-m')]) }}" wire:navigate
                        class="inline-flex h-9 items-center rounded border border-zinc-300 px-3 text-sm text-zinc-600 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800">
                        Hoje
                    </a>
                    <a href="{{ route('appointments.index', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}"
                        wire:navigate
                        class="inline-flex size-9 items-center justify-center rounded border border-zinc-300 text-zinc-600 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800"
                        aria-label="Próximo mês">
                        <flux:icon.chevron-right class="size-4" />
                    </a>
                </div>

                <div class="text-center sm:px-4">
                    <h2
                        class="capitalize text-3xl font-light tracking-tight text-zinc-700 dark:text-zinc-100 sm:text-4xl">
                        {{ $month->translatedFormat('F Y') }}</h2>
                    <p class="mt-1 text-xs text-zinc-400">
                        {{ $occurrencesCount }} atendimento(s) no período
                        @if ($teacherFilter === 'mine')
                            · meus alunos
                        @elseif ($teacherFilter !== 'all')
                            · {{ $teachers->firstWhere('id', (int) $teacherFilter)?->name ?? 'professor selecionado' }}
                        @endif
                    </p>
                    <p class="mt-1 inline-flex items-center gap-1.5 text-xs text-zinc-400">
                        <span class="inline-block size-2.5 rounded-full border border-sky-300 bg-sky-200"></span>
                        Devolução de equipamento
                    </p>
                </div>

                <form method="GET" action="{{ route('appointments.index') }}" class="flex items-center justify-start gap-2 sm:justify-end">
                    <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                    <label for="teacher-filter" class="text-sm text-zinc-500 dark:text-zinc-400">Professor</label>
                    <select id="teacher-filter" name="teacher" class="app-input h-9 min-h-9 py-1 sm:max-w-56" onchange="this.form.submit()">
                        <option value="all" @selected($teacherFilter === 'all')>Todos os professores</option>
                        <option value="mine" @selected($teacherFilter === 'mine')>Meus alunos</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected($teacherFilter === (string) $teacher->id)>{{ $teacher->name }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="app-button app-button-secondary min-h-9">Filtrar</button></noscript>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-[980px] w-full border-separate border-spacing-0 table-fixed">
                    <thead>
                        <tr
                            class="bg-zinc-50 text-center text-xs font-semibold uppercase tracking-[0.18em] text-zinc-500 dark:bg-zinc-950 dark:text-zinc-400">
                            @foreach (['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'] as $weekday)
                            <th
                                class="border-b border-r border-zinc-200 px-3 py-3 last:border-r-0 dark:border-zinc-800">
                                {{ $weekday }}
                            </th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($calendarWeeks as $week)
                        <tr>
                            @foreach ($week as $day)
                            <td @class([ 'group align-top border-r border-b border-zinc-200 bg-white p-3 transition-colors last:border-r-0 dark:border-zinc-800 dark:bg-zinc-900'
                                , 'bg-zinc-50/70 dark:bg-zinc-950/45'=> ! $day['date']->isSameMonth($month),
                                'bg-amber-50/80 dark:bg-amber-950/20' => $day['date']->isToday(),
                                ]) style="height: 11.5rem;">
                                <div class="flex items-start justify-between gap-3">
                                    <button type="button" data-appointment-date="{{ $day['date']->format('Y-m-d') }}"
                                        @disabled($day['date']->isBefore(today()))
                                        @class([ 'flex h-9 min-w-9 items-center justify-center rounded-full border text-sm font-semibold transition'
                                        , 'border-amber-300 bg-amber-200 text-zinc-900 shadow-sm shadow-amber-100/60 dark:border-amber-700 dark:bg-amber-500 dark:text-white dark:shadow-none'=>
                                        $day['date']->isToday(),
                                        'border-zinc-200 bg-zinc-100 text-zinc-700 hover:border-zinc-300
                                        hover:bg-zinc-200 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200
                                        dark:hover:border-zinc-600 dark:hover:bg-zinc-700' => ! $day['date']->isToday(),
                                        'cursor-not-allowed opacity-45' => $day['date']->isBefore(today()),
                                        ])>
                                        {{ $day['date']->day }}
                                    </button>

                                    <div
                                        class="pt-1 text-right text-[11px] leading-none text-zinc-400 dark:text-zinc-500">
                                        @if ($day['date']->isToday())
                                        Hoje
                                        @elseif (! $day['date']->isSameMonth($month))
                                        Fora do mês
                                        @endif
                                    </div>
                                </div>

                                <div class="mt-3 space-y-2">
                                    @foreach ($day['appointments'] as $appointment)
                                    <button type="button"
                                        data-edit-attendance
                                        data-appointment-id="{{ $appointment->id }}"
                                        data-appointment-date="{{ $day['date']->toDateString() }}"
                                        data-appointment-status="{{ $appointment->occurrence_status }}"
                                        data-appointment-future="{{ $day['date']->isAfter(today()) ? '1' : '0' }}"
                                        data-student-name="{{ $appointment->sheet->student->name }}"
                                        data-teacher-name="{{ $appointment->sheet->user?->name }}"
                                        data-occurrence-note="{{ $appointment->occurrence_note }}"
                                        data-rescheduled-date="{{ $appointment->occurrence_rescheduled_at?->format('d/m/Y') }}"
                                        data-rescheduled-time="{{ $appointment->occurrence_rescheduled_at?->format('H:i') }}"
                                        @class([ 'block w-full rounded-xl border px-2.5 py-2 text-left text-xs leading-5 shadow-sm transition-transform group-hover:-translate-y-0.5'
                                        , 'border-zinc-200 bg-zinc-100 text-zinc-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100'=>
                                        $appointment->occurrence_status === \App\Models\Appointment::STATUS_SCHEDULED,
                                        'border-emerald-500/30 bg-emerald-600 text-white dark:border-emerald-400/40
                                        dark:bg-emerald-500' => $appointment->occurrence_status ===
                                        \App\Models\Appointment::STATUS_PRESENT,
                                        'border-red-500/30 bg-red-500 text-white dark:border-red-400/40
                                        dark:bg-red-500' => $appointment->occurrence_status ===
                                        \App\Models\Appointment::STATUS_ABSENT,
                                        'border-amber-500/30 bg-amber-400 text-amber-950 dark:border-amber-400/40 dark:bg-amber-500 dark:text-zinc-950' =>
                                        $appointment->occurrence_status === \App\Models\Appointment::STATUS_JUSTIFIED_ABSENCE,
                                        ]) title="{{ $appointment->sheet->student->name }} — {{ $appointment->comment }}{{ $appointment->occurrence_note ? ' — Obs.: '.$appointment->occurrence_note : '' }}">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-semibold">{{ $appointment->start_at->format('H:i')
                                                }}</span>
                                            <span class="truncate text-[11px] uppercase tracking-wide opacity-80">
                                                {{ \App\Models\Appointment::statuses()[$appointment->occurrence_status] ?? 'Status'
                                                }}
                                            </span>
                                        </div>
                                        <div class="mt-1 max-h-10 overflow-hidden font-medium leading-5">
                                            {{ $appointment->sheet->student->name }}
                                        </div>
                                        @if ($appointment->sheet->user)
                                        <div class="truncate text-[11px] opacity-80">Prof. {{ $appointment->sheet->user->name }}</div>
                                        @endif
                                        @if ($appointment->rescheduledFrom)
                                        <div class="mt-1 text-[11px] font-semibold uppercase tracking-wide opacity-80">Reposição</div>
                                        @endif
                                        @if ($appointment->occurrence_rescheduled_at)
                                        <div class="mt-1 text-[11px] opacity-90">
                                            Reagendado: {{ $appointment->occurrence_rescheduled_at->format('d/m H:i') }}
                                        </div>
                                        @endif
                                    </button>
                                    @endforeach

                                    @foreach ($day['loans'] as $loan)
                                    @php
                                        $loanReturned = $loan->status === \App\Models\Estoque\Enums\EquipmentLoanStatus::Returned;
                                        $loanOverdue = ! $loanReturned && $loan->due_at->isPast();
                                        $loanItems = $loan->items
                                            ->map(fn ($item) => $item->quantity.'× '.($item->equipment?->name ?? 'Equipamento removido'))
                                            ->join(', ');
                                    @endphp
                                    <button type="button"
                                        data-loan-return
                                        data-loan-id="{{ $loan->id }}"
                                        data-loan-loanee="{{ $loan->loanee->name }}"
                                        data-loan-items="{{ $loanItems }}"
                                        data-loan-loaned-at="{{ $loan->loaned_at->format('d/m/Y H:i') }}"
                                        data-loan-due-at="{{ $loan->due_at->format('d/m/Y H:i') }}"
                                        data-loan-returned-at="{{ $loan->returned_at?->format('d/m/Y H:i') }}"
                                        data-loan-overdue="{{ $loanOverdue ? '1' : '0' }}"
                                        @class([
                                            'block w-full rounded-xl border border-sky-200 bg-sky-100 px-2.5 py-2 text-left text-xs leading-5 text-sky-900 shadow-sm transition-transform group-hover:-translate-y-0.5 dark:border-sky-800 dark:bg-sky-900/50 dark:text-sky-100',
                                            'opacity-60' => $loanReturned,
                                        ])
                                        title="Devolução de equipamento — {{ $loan->loanee->name }}: {{ $loanItems }}">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-semibold">{{ $loan->due_at->format('H:i') }}</span>
                                            <span class="truncate text-[11px] uppercase tracking-wide opacity-80">
                                                {{ $loanReturned ? 'Devolvido' : ($loanOverdue ? 'Atrasado' : 'Devolução') }}
                                            </span>
                                        </div>
                                        <div class="mt-1 max-h-10 overflow-hidden font-medium leading-5">{{ $loan->loanee->name }}</div>
                                        <div class="truncate text-[11px] opacity-80">{{ $loanItems }}</div>
                                    </button>
                                    @endforeach

                                    @if ($day['appointments']->isEmpty() && $day['loans']->isEmpty())
                                    <div
                                        class="rounded-xl border border-dashed border-zinc-200 bg-zinc-50 px-3 py-4 text-center text-xs text-zinc-400 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-500">
                                        Sem atendimentos
                                    </div>
                                    @endif
                                </div>
                            </td>
                            @endforeach
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <dialog id="appointment-dialog"
            class="m-auto w-[calc(100%-2rem)] max-w-2xl rounded-xl bg-transparent p-0 backdrop:bg-zinc-950/55 dark:backdrop:bg-black/70">
            <form method="POST" action="{{ route('appointments.store') }}"
                class="app-card max-h-[calc(100vh-2rem)] overflow-y-auto">
                @csrf

                <div class="app-card-header flex items-start justify-between gap-4">
                    <div>
                        <h2 class="app-card-title">Cadastrar atendimento</h2>
                        <p class="app-card-description">O atendimento será repetido semanalmente no dia selecionado, até a data final.</p>
                    </div>
                    <button type="button" class="app-button app-button-secondary min-h-9 px-3"
                        data-close-appointment-dialog aria-label="Fechar">
                        <flux:icon.x-mark class="size-4" />
                    </button>
                </div>

                @if ($sheets->isEmpty())
                <div class="p-6 text-sm text-zinc-600 dark:text-zinc-400">
                    Nenhum aluno tem ficha ainda. Abra a ficha de um aluno antes de agendar um atendimento.
                </div>
                @else
                <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                    <div class="space-y-2 sm:col-span-2">
                        <label for="sheet_id" class="app-label">Aluno<span class="app-required">*</span></label>
                        <select id="sheet_id" name="sheet_id" class="app-input" required>
                            <option value="" disabled @selected(old('sheet_id')===null)>Selecione o aluno</option>
                            @foreach ($sheets as $sheet)
                            <option value="{{ $sheet->id }}" @selected((string) old('sheet_id')===(string) $sheet->id)>
                                {{ $sheet->student->name }}{{ $sheet->user ? ' — Prof. '.$sheet->user->name : '' }}
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label for="weekday" class="app-label">Dia da semana<span class="app-required">*</span></label>
                        <select id="weekday" name="weekday" class="app-input" required>
                            <option value="" disabled @selected(old('weekday') === null)>Selecione o dia da semana</option>
                            @foreach (\App\Models\Appointment::weekdays() as $value => $label)
                                <option value="{{ $value }}" @selected((string) old('weekday') === (string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label for="appointment_time" class="app-label">Horário do atendimento<span class="app-required">*</span></label>
                        <input id="appointment_time" name="appointment_time" type="time"
                            value="{{ old('appointment_time', '08:00') }}" class="app-input" required>
                    </div>

                    <div class="space-y-2 sm:col-span-2">
                        <label for="end_date" class="app-label">Data final da recorrência<span class="app-required">*</span></label>
                        <input id="end_date" name="end_date" type="text" inputmode="numeric" maxlength="10" placeholder="00/00/0000" data-date-mask
                            value="{{ old('end_date', today()->addMonth()->format('d/m/Y')) }}" class="app-input" required>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">
                            O primeiro atendimento será agendado automaticamente no próximo dia da semana selecionado.
                        </p>
                    </div>

                    <div class="space-y-2">
                        <label for="category" class="app-label">Categoria<span class="app-required">*</span></label>
                        <select id="category" name="category" class="app-input" required>
                            @foreach (\App\Models\Appointment::categories() as $value => $label)
                            <option value="{{ $value }}" @selected((string) old('category',
                                \App\Models\Appointment::CATEGORY_ASSESSMENT)===(string) $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label for="comment" class="app-label">Observação<span class="app-required">*</span></label>
                        <textarea id="comment" name="comment" rows="4" class="app-input"
                            required>{{ old('comment') }}</textarea>
                    </div>
                </div>

                <div class="flex justify-end border-t border-zinc-200 p-5 dark:border-zinc-800 sm:px-6">
                    <button type="submit" class="app-button app-button-primary">
                        <flux:icon.calendar-days class="size-4" />
                        Agendar atendimento
                    </button>
                </div>
                @endif
            </form>
        </dialog>

        <dialog id="attendance-dialog"
            class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-xl bg-transparent p-0 backdrop:bg-zinc-950/55 dark:backdrop:bg-black/70">
            <form method="POST" class="app-card" data-attendance-form
                data-action-template="{{ route('appointments.occurrences.update', ['appointment' => '__APPOINTMENT__', 'date' => '__DATE__']) }}">
                @csrf
                @method('PATCH')

                <div class="app-card-header flex items-start justify-between gap-4">
                    <div>
                        <h2 class="app-card-title">Registrar presença</h2>
                        <p class="app-card-description" data-attendance-description></p>
                    </div>
                    <button type="button" class="app-button app-button-secondary min-h-9 px-3"
                        data-close-attendance-dialog aria-label="Fechar">
                        <flux:icon.x-mark class="size-4" />
                    </button>
                </div>

                <div class="space-y-3 p-5 sm:p-6">
                    <p class="hidden rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-200"
                        data-attendance-future-note>
                        Este atendimento ainda não aconteceu. Por enquanto, só é possível registrar falta justificada; presença e falta ficam disponíveis a partir do dia do atendimento.
                    </p>

                    @foreach (\App\Models\Appointment::attendanceStatuses() as $value => $label)
                        <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-zinc-200 p-4 transition hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">
                            <input type="radio" name="status" value="{{ $value }}"
                                data-allowed-in-future="{{ $value === \App\Models\Appointment::STATUS_JUSTIFIED_ABSENCE ? '1' : '0' }}"
                                class="size-4 border-zinc-300 text-red-700 focus:ring-red-500" required>
                            <span class="font-medium text-zinc-900 dark:text-white">{{ $label }}</span>
                        </label>
                    @endforeach

                    <input type="hidden" name="attendance_appointment" data-attendance-appointment>
                    <input type="hidden" name="attendance_date" data-attendance-date>

                    <div class="hidden space-y-4 rounded-lg border border-amber-300 bg-amber-50/60 p-4 dark:border-amber-800 dark:bg-amber-950/20"
                        data-justified-fields>
                        <div class="space-y-2">
                            <label for="attendance_note" class="app-label">Observação (opcional)</label>
                            <textarea id="attendance_note" name="note" rows="3" maxlength="1000" class="app-input"
                                placeholder="Ex.: consulta médica, avisou por telefone"></textarea>
                        </div>

                        <label class="flex cursor-pointer items-center gap-3">
                            <input type="checkbox" name="reschedule" value="1" class="size-4 rounded border-zinc-300"
                                data-reschedule-toggle>
                            <span class="font-medium text-zinc-900 dark:text-white">Reagendar atendimento</span>
                        </label>

                        <div class="hidden grid gap-4 sm:grid-cols-2" data-reschedule-fields>
                            <div class="space-y-2">
                                <label for="reschedule_date" class="app-label">Nova data<span class="app-required">*</span></label>
                                <input id="reschedule_date" name="reschedule_date" type="text" inputmode="numeric" maxlength="10"
                                    placeholder="00/00/0000" data-date-mask class="app-input">
                            </div>
                            <div class="space-y-2">
                                <label for="reschedule_time" class="app-label">Novo horário<span class="app-required">*</span></label>
                                <input id="reschedule_time" name="reschedule_time" type="time" class="app-input">
                            </div>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 sm:col-span-2">
                                Pode ser em qualquer dia da semana e horário. Será criado um atendimento avulso de reposição para este aluno.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 p-5 dark:border-zinc-800 sm:flex-row sm:justify-between sm:px-6">
                    <button type="submit" form="delete-appointment-series-form" class="app-button app-button-danger">
                        <flux:icon.trash class="size-4" />
                        Excluir todos os atendimentos
                    </button>
                    <div class="flex flex-col-reverse gap-2 sm:flex-row">
                        <button type="submit" name="status" value="{{ \App\Models\Appointment::STATUS_SCHEDULED }}" formnovalidate
                            class="app-button app-button-secondary hidden" data-attendance-undo
                            onclick="if (!confirm('Desfazer a marcação deste dia? O atendimento voltará a ficar como agendado.')) return false; this.form.querySelectorAll('input[name=status]').forEach((radio) => { radio.checked = false; });">
                            <flux:icon.arrow-uturn-left class="size-4" />
                            Desfazer marcação
                        </button>
                        <button type="submit" class="app-button app-button-primary" data-attendance-submit>
                            <flux:icon.check class="size-4" />
                            Salvar presença
                        </button>
                    </div>
                </div>
            </form>

            <form method="POST" id="delete-appointment-series-form" data-delete-appointment-form
                data-action-template="{{ route('appointments.destroy', ['appointment' => '__APPOINTMENT__']) }}"
                onsubmit="return confirm('Excluir todos os atendimentos desta recorrência? Esta ação não pode ser desfeita.');">
                @csrf
                @method('DELETE')
                <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
            </form>
        </dialog>

        <dialog id="loan-return-dialog"
            class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-xl bg-transparent p-0 backdrop:bg-zinc-950/55 dark:backdrop:bg-black/70">
            <form method="POST" class="app-card" data-loan-return-form
                data-action-template="{{ route('equipmentLoans.return', ['equipmentLoan' => '__LOAN__']) }}"
                onsubmit="return confirm('Confirmar a devolução de todos os equipamentos deste empréstimo?');">
                @csrf
                @method('PATCH')
                <input type="hidden" name="from" value="calendar">
                <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">

                <div class="app-card-header flex items-start justify-between gap-4">
                    <div>
                        <h2 class="app-card-title">Devolução de equipamento</h2>
                        <p class="app-card-description" data-loan-loanee></p>
                    </div>
                    <button type="button" class="app-button app-button-secondary min-h-9 px-3"
                        data-close-loan-dialog aria-label="Fechar">
                        <flux:icon.x-mark class="size-4" />
                    </button>
                </div>

                <dl class="grid gap-3 p-5 text-sm sm:grid-cols-2 sm:p-6">
                    <div class="sm:col-span-2">
                        <dt class="app-label">Equipamentos</dt>
                        <dd class="mt-1 text-zinc-700 dark:text-zinc-300" data-loan-items></dd>
                    </div>
                    <div>
                        <dt class="app-label">Emprestado em</dt>
                        <dd class="mt-1 text-zinc-700 dark:text-zinc-300" data-loan-loaned-at></dd>
                    </div>
                    <div>
                        <dt class="app-label">Devolução prevista</dt>
                        <dd class="mt-1 text-zinc-700 dark:text-zinc-300" data-loan-due-at></dd>
                    </div>
                    <p class="hidden rounded-lg border border-red-300 bg-red-50 p-3 text-red-800 dark:border-red-800 dark:bg-red-950/40 dark:text-red-200 sm:col-span-2"
                        data-loan-overdue-note>
                        A data prevista de devolução já passou.
                    </p>
                    <p class="hidden rounded-lg border border-sky-300 bg-sky-50 p-3 text-sky-900 dark:border-sky-800 dark:bg-sky-950/40 dark:text-sky-100 sm:col-span-2"
                        data-loan-returned-note></p>
                </dl>

                <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 p-5 dark:border-zinc-800 sm:flex-row sm:justify-end sm:px-6">
                    <a href="{{ route('equipmentLoans.index') }}" wire:navigate class="app-button app-button-secondary">Ver empréstimos</a>
                    <button type="submit" class="app-button app-button-primary" data-loan-return-submit>
                        <flux:icon.check class="size-4" />
                        Confirmar devolução
                    </button>
                </div>
            </form>
        </dialog>

    </div>

    <script>
        // Observação e reagendamento só aparecem (e só são enviados) com "Falta justificada" marcada.
        function syncJustifiedFields(attendanceDialog) {
            const justified = attendanceDialog.querySelector(
                'input[type="radio"][name="status"][value="{{ \App\Models\Appointment::STATUS_JUSTIFIED_ABSENCE }}"]',
            ).checked;
            const reschedule = attendanceDialog.querySelector('[data-reschedule-toggle]').checked;

            attendanceDialog.querySelector('[data-justified-fields]').classList.toggle('hidden', !justified);
            attendanceDialog.querySelector('[data-reschedule-fields]').classList.toggle('hidden', !(justified && reschedule));

            attendanceDialog.querySelectorAll('[data-justified-fields] textarea, [data-justified-fields] input').forEach((field) => {
                field.disabled = !justified;
            });
            attendanceDialog.querySelectorAll('[data-reschedule-fields] input').forEach((field) => {
                field.disabled = !(justified && reschedule);
                field.required = justified && reschedule;
            });
        }

        document.addEventListener('change', (event) => {
            const attendanceDialog = event.target.closest('#attendance-dialog');

            if (attendanceDialog && event.target.matches('input[name="status"], [data-reschedule-toggle]')) {
                syncJustifiedFields(attendanceDialog);
            }
        });

        document.addEventListener('click', (event) => {
            const dialog = document.querySelector('#appointment-dialog');
            const attendanceDialog = document.querySelector('#attendance-dialog');
            const attendanceButton = event.target.closest('[data-edit-attendance]');

            if (attendanceButton && attendanceDialog) {
                const form = attendanceDialog.querySelector('[data-attendance-form]');
                const deleteForm = attendanceDialog.querySelector('[data-delete-appointment-form]');
                const date = attendanceButton.dataset.appointmentDate;
                const formattedDate = new Intl.DateTimeFormat('pt-BR', { timeZone: 'UTC' })
                    .format(new Date(date + 'T12:00:00Z'));

                form.action = form.dataset.actionTemplate
                    .replace('__APPOINTMENT__', attendanceButton.dataset.appointmentId)
                    .replace('__DATE__', date);

                deleteForm.action = deleteForm.dataset.actionTemplate
                    .replace('__APPOINTMENT__', attendanceButton.dataset.appointmentId);

                attendanceDialog.querySelector('[data-attendance-description]').textContent =
                    attendanceButton.dataset.studentName + ' · ' + formattedDate
                    + (attendanceButton.dataset.teacherName ? ' · Prof. ' + attendanceButton.dataset.teacherName : '');

                const isFuture = attendanceButton.dataset.appointmentFuture === '1';

                attendanceDialog.querySelectorAll('input[type="radio"][name="status"]').forEach((input) => {
                    input.checked = input.value === attendanceButton.dataset.appointmentStatus;
                    input.disabled = isFuture && input.dataset.allowedInFuture !== '1';
                    input.closest('label').classList.toggle('opacity-50', input.disabled);
                });

                attendanceDialog.querySelector('[data-attendance-appointment]').value = attendanceButton.dataset.appointmentId;
                attendanceDialog.querySelector('[data-attendance-date]').value = date;
                attendanceDialog.querySelector('[name="note"]').value = attendanceButton.dataset.occurrenceNote || '';
                attendanceDialog.querySelector('[data-reschedule-toggle]').checked = !!attendanceButton.dataset.rescheduledDate;
                attendanceDialog.querySelector('[name="reschedule_date"]').value = attendanceButton.dataset.rescheduledDate || '';
                attendanceDialog.querySelector('[name="reschedule_time"]').value = attendanceButton.dataset.rescheduledTime || '';
                syncJustifiedFields(attendanceDialog);

                attendanceDialog.querySelector('[data-attendance-future-note]').classList.toggle('hidden', !isFuture);
                attendanceDialog.querySelector('[data-attendance-undo]').classList.toggle(
                    'hidden',
                    attendanceButton.dataset.appointmentStatus === '{{ \App\Models\Appointment::STATUS_SCHEDULED }}',
                );

                attendanceDialog.showModal();
                return;
            }

            const loanButton = event.target.closest('[data-loan-return]');
            const loanDialog = document.querySelector('#loan-return-dialog');

            if (loanButton && loanDialog) {
                const loanForm = loanDialog.querySelector('[data-loan-return-form]');
                const returnedAt = loanButton.dataset.loanReturnedAt;

                loanForm.action = loanForm.dataset.actionTemplate.replace('__LOAN__', loanButton.dataset.loanId);
                loanDialog.querySelector('[data-loan-loanee]').textContent = loanButton.dataset.loanLoanee;
                loanDialog.querySelector('[data-loan-items]').textContent = loanButton.dataset.loanItems;
                loanDialog.querySelector('[data-loan-loaned-at]').textContent = loanButton.dataset.loanLoanedAt;
                loanDialog.querySelector('[data-loan-due-at]').textContent = loanButton.dataset.loanDueAt;
                loanDialog.querySelector('[data-loan-overdue-note]').classList.toggle('hidden', loanButton.dataset.loanOverdue !== '1');

                const returnedNote = loanDialog.querySelector('[data-loan-returned-note]');
                returnedNote.textContent = returnedAt ? `Devolução confirmada em ${returnedAt}.` : '';
                returnedNote.classList.toggle('hidden', !returnedAt);
                loanDialog.querySelector('[data-loan-return-submit]').classList.toggle('hidden', !!returnedAt);

                loanDialog.showModal();
                return;
            }

            if (event.target.closest('[data-close-loan-dialog]')) {
                loanDialog?.close();
                return;
            }

            if (event.target.closest('[data-close-attendance-dialog]')) {
                attendanceDialog?.close();
                return;
            }

            if (!dialog) {
                return;
            }

            const openDialog = () => {
                if (!dialog.open) {
                    dialog.showModal();
                }
            };

            if (event.target.closest('[data-open-appointment-dialog]')) {
                openDialog();
                return;
            }

            if (event.target.closest('[data-close-appointment-dialog]')) {
                dialog.close();
                return;
            }

            const dateButton = event.target.closest('[data-appointment-date]');

            if (dateButton) {
                const date = dateButton.dataset.appointmentDate;
                const endDate = dialog.querySelector('[name="end_date"]');
                const weekday = dialog.querySelector('[name="weekday"]');

                if (endDate) {
                    endDate.value = date.split('-').reverse().join('/');
                }

                if (weekday) {
                    weekday.value = new Date(`${date}T12:00:00`).getDay().toString();
                }

                openDialog();
            }
        });

        @php
            $attendanceOld = \Illuminate\Support\Arr::only(
                (array) request()->old(),
                ['status', 'note', 'reschedule', 'reschedule_date', 'reschedule_time'],
            );
        @endphp
        @if ($errors->getBag('attendance')->any() && old('attendance_appointment'))
            (() => {
                const button = document.querySelector(
                    `[data-edit-attendance][data-appointment-id="{{ (int) old('attendance_appointment') }}"][data-appointment-date="{{ preg_replace('/[^0-9-]/', '', (string) old('attendance_date')) }}"]`,
                );
                const attendanceDialog = document.querySelector('#attendance-dialog');

                if (!button || !attendanceDialog) {
                    return;
                }

                button.click();

                const old = @json($attendanceOld);
                attendanceDialog.querySelectorAll('input[type="radio"][name="status"]').forEach((input) => {
                    input.checked = !input.disabled && input.value === String(old.status ?? '');
                });
                attendanceDialog.querySelector('[name="note"]').value = old.note ?? '';
                attendanceDialog.querySelector('[data-reschedule-toggle]').checked = old.reschedule === '1';
                attendanceDialog.querySelector('[name="reschedule_date"]').value = old.reschedule_date ?? '';
                attendanceDialog.querySelector('[name="reschedule_time"]').value = old.reschedule_time ?? '';
                syncJustifiedFields(attendanceDialog);
            })();
        @endif

        @if ($errors->getBag('default')->any())
            document.querySelector('#appointment-dialog')?.showModal();
        @endif
    </script>
</x-layouts::app>
