<?php

namespace App\Http\Controllers;

use App\Http\Requests\AppointmentRequest;
use App\Models\Appointment;
use App\Models\AppointmentOccurrence;
use App\Models\Estoque\EquipmentLoan;
use App\Models\Sheet;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'teacher' => ['nullable', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! in_array($value, ['all', 'mine'], true) && ! (ctype_digit((string) $value) && User::query()->whereKey($value)->exists())) {
                    $fail('Selecione um professor válido.');
                }
            }],
        ]);

        // O filtro fica guardado na sessão: trocar de mês ou registrar uma presença não volta para "Todos".
        if (isset($validated['teacher'])) {
            $request->session()->put('calendar.teacher', $validated['teacher']);
        }

        $teacherFilter = (string) $request->session()->get('calendar.teacher', 'all');

        if (ctype_digit($teacherFilter) && ! User::query()->whereKey($teacherFilter)->exists()) {
            $teacherFilter = 'all';
        }

        $filteredTeacherId = match (true) {
            $teacherFilter === 'mine' => $request->user()->id,
            ctype_digit($teacherFilter) => (int) $teacherFilter,
            default => null,
        };

        $month = Carbon::createFromFormat('!Y-m', $validated['month'] ?? now()->format('Y-m'));
        $firstDay = $month->copy()->startOfMonth()->startOfWeek(Carbon::SUNDAY);
        $lastDay = $month->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY);

        $appointments = Appointment::query()
            ->with([
                'sheet.student',
                'sheet.user',
                'rescheduledFrom.appointment',
                'occurrences' => fn ($query) => $query->with('rescheduledAppointment')->whereBetween('appointment_date', [
                    $firstDay->toDateString(),
                    $lastDay->toDateString(),
                ]),
            ])
            ->whereHas('sheet', fn ($query) => $query
                ->has('student')
                ->when($filteredTeacherId, fn ($query, int $teacherId) => $query->where('user_id', $teacherId)))
            ->where('start_at', '<=', $lastDay->copy()->endOfDay())
            ->where('end_at', '>=', $firstDay->copy()->startOfDay())
            ->orderBy('start_at')
            ->get();

        // Devoluções de equipamentos previstas no período (todos os empréstimos da clínica, como na tela de empréstimos).
        $loans = EquipmentLoan::query()
            ->with(['loanee', 'items.equipment'])
            ->whereBetween('due_at', [$firstDay->copy()->startOfDay(), $lastDay->copy()->endOfDay()])
            ->orderBy('due_at')
            ->get();

        // Pré-indexa tudo uma vez: cada dia da grade só consulta os atendimentos do seu dia da semana e encontra a
        // marcação do dia direto pela data, em vez de testar todos os atendimentos contra todos os 42 dias.
        // Mesma regra de Appointment::occursOn(): mesmo dia da semana e data entre o início e o fim da recorrência.
        $appointmentsByWeekday = $appointments->groupBy('weekday');
        $periods = $appointments->mapWithKeys(fn (Appointment $appointment): array => [
            $appointment->id => [$appointment->start_at->toDateString(), $appointment->end_at->toDateString()],
        ]);
        $occurrencesByDate = $appointments->mapWithKeys(fn (Appointment $appointment): array => [
            $appointment->id => $appointment->occurrences->keyBy(fn (AppointmentOccurrence $occurrence) => $occurrence->appointment_date->toDateString()),
        ]);
        $loansByDate = $loans->groupBy(fn (EquipmentLoan $loan) => $loan->due_at->toDateString());

        $calendarWeeks = collect(Carbon::parse($firstDay)->daysUntil($lastDay))
            ->map(function (Carbon $date) use ($appointmentsByWeekday, $periods, $occurrencesByDate, $loansByDate): array {
                $day = $date->toDateString();

                return [
                    'date' => $date,
                    'loans' => $loansByDate->get($day, collect())->values(),
                    'appointments' => $appointmentsByWeekday->get($date->dayOfWeek, collect())
                        ->filter(fn (Appointment $appointment): bool => $periods[$appointment->id][0] <= $day && $periods[$appointment->id][1] >= $day)
                        ->map(function (Appointment $appointment) use ($day, $occurrencesByDate): Appointment {
                            $calendarAppointment = clone $appointment;
                            $occurrence = $occurrencesByDate[$appointment->id]->get($day);

                            $calendarAppointment->setAttribute('occurrence_status', $occurrence?->status ?? Appointment::STATUS_SCHEDULED);
                            $calendarAppointment->setAttribute('occurrence_note', $occurrence?->note);
                            $calendarAppointment->setAttribute('occurrence_rescheduled_at', $occurrence?->rescheduledAppointment?->start_at);

                            return $calendarAppointment;
                        })
                        ->values(),
                ];
            })
            ->chunk(7);

        $occurrencesCount = $calendarWeeks
            ->flatten(1)
            ->sum(fn (array $day): int => $day['appointments']->count());

        // Calendário compartilhado: qualquer usuário agenda para qualquer aluno com ficha.
        $sheets = Sheet::query()
            ->with(['student', 'user'])
            ->has('student')
            ->get()
            ->sortBy(fn (Sheet $sheet) => mb_strtolower($sheet->student->name))
            ->values();

        $teachers = User::query()->active()->orderBy('name')->get(['id', 'name']);

        return view('appointments.index', compact(
            'appointments', 'calendarWeeks', 'month', 'occurrencesCount', 'sheets', 'teachers', 'teacherFilter',
        ));
    }

    public function store(AppointmentRequest $request): RedirectResponse
    {
        $validated = $this->appointmentAttributes($request);

        Appointment::create([
            ...$validated,
            'status' => Appointment::STATUS_SCHEDULED,
        ]);

        return redirect()
            ->route('appointments.index', ['month' => now()->format('Y-m')])
            ->with('status', 'Atendimento cadastrado com sucesso.');
    }

    public function destroy(Request $request, Appointment $appointment): RedirectResponse
    {
        DB::transaction(function () use ($appointment): void {
            // Pending make-up appointments of this series go away with it.
            $appointment->occurrences()
                ->whereNotNull('rescheduled_appointment_id')
                ->get()
                ->each(fn (AppointmentOccurrence $occurrence) => $this->discardReschedule($occurrence));

            $appointment->delete();
        });

        return redirect()
            ->route('appointments.index', ['month' => $request->input('month', now()->format('Y-m'))])
            ->with('status', 'Todos os atendimentos desta recorrência foram excluídos com sucesso.');
    }

    public function updateOccurrenceStatus(Request $request, Appointment $appointment, string $date): RedirectResponse
    {
        $justified = Appointment::STATUS_JUSTIFIED_ABSENCE;

        $validated = $request->validateWithBag('attendance', [
            'status' => ['required', 'integer', Rule::in([
                Appointment::STATUS_SCHEDULED,
                ...array_keys(Appointment::attendanceStatuses()),
            ])],
            'note' => ["exclude_unless:status,{$justified}", 'nullable', 'string', 'max:1000'],
            'reschedule' => ["exclude_unless:status,{$justified}", 'nullable', 'boolean'],
            'reschedule_date' => ["exclude_unless:status,{$justified}", 'exclude_unless:reschedule,1', 'required', 'date_format:d/m/Y', 'after_or_equal:today'],
            'reschedule_time' => ["exclude_unless:status,{$justified}", 'exclude_unless:reschedule,1', 'required', 'date_format:H:i'],
        ], [
            'reschedule_date.after_or_equal' => 'A nova data do atendimento não pode ser anterior a hoje.',
        ], [
            'note' => 'observação',
            'reschedule_date' => 'nova data',
            'reschedule_time' => 'novo horário',
        ]);

        $status = (int) $validated['status'];

        abort_unless(Carbon::canBeCreatedFromFormat($date, 'Y-m-d'), 404);

        $occurrenceDate = Carbon::createFromFormat('!Y-m-d', $date);
        abort_unless($occurrenceDate && $appointment->occursOn($occurrenceDate), 422);

        $occurrence = $appointment->occurrences()
            ->whereDate('appointment_date', $occurrenceDate->toDateString())
            ->first();

        $redirect = redirect()->route('appointments.index', ['month' => $occurrenceDate->format('Y-m')]);

        // "Agendado" desfaz a marcação: a ocorrência volta a não ter presença, falta ou falta justificada.
        if ($status === Appointment::STATUS_SCHEDULED) {
            DB::transaction(function () use ($occurrence): void {
                if ($occurrence) {
                    $this->discardReschedule($occurrence);
                    $occurrence->delete();
                }
            });

            return $redirect->with('status', 'Marcação desfeita. O atendimento voltou a ficar como agendado.');
        }

        // Presença e falta só depois que o atendimento acontece; a falta justificada pode ser avisada com antecedência.
        if ($occurrenceDate->isAfter(today()) && $status !== $justified) {
            throw ValidationException::withMessages([
                'status' => 'Para um atendimento que ainda não aconteceu, só é possível registrar falta justificada.',
            ])->errorBag('attendance');
        }

        $rescheduleAt = isset($validated['reschedule_date'])
            ? Carbon::createFromFormat('!d/m/Y H:i', "{$validated['reschedule_date']} {$validated['reschedule_time']}")
            : null;

        if ($rescheduleAt) {
            $this->ensureRescheduleIsCoherent($appointment, $rescheduleAt, $occurrence?->rescheduled_appointment_id);
        }

        DB::transaction(function () use ($appointment, $occurrenceDate, $status, $justified, $validated, $rescheduleAt): void {
            $occurrence = $appointment->occurrences()->updateOrCreate(
                ['appointment_date' => $occurrenceDate->toDateString()],
                [
                    'status' => $status,
                    'note' => $status === $justified ? ($validated['note'] ?? null) : null,
                ],
            );

            if (! $rescheduleAt) {
                $this->discardReschedule($occurrence);

                return;
            }

            $makeUp = $occurrence->rescheduledAppointment ?? new Appointment;
            $makeUp->fill([
                'sheet_id' => $appointment->sheet_id,
                'start_at' => $rescheduleAt,
                'end_at' => $rescheduleAt,
                'weekday' => $rescheduleAt->dayOfWeek,
                'status' => Appointment::STATUS_SCHEDULED,
                'category' => $appointment->category,
                'comment' => 'Reposição do atendimento de '.$occurrenceDate->format('d/m/Y').' às '.$appointment->start_at->format('H:i').'.',
            ])->save();

            $occurrence->update(['rescheduled_appointment_id' => $makeUp->id]);
        });

        return $redirect->with('status', $rescheduleAt
            ? 'Falta justificada registrada e atendimento reagendado para '.$rescheduleAt->format('d/m/Y \à\s H:i').'.'
            : 'Presença do atendimento atualizada com sucesso.');
    }

    /**
     * The make-up must be in the future and cannot clash with another appointment of the same student
     * (including the very occurrence that was missed).
     */
    private function ensureRescheduleIsCoherent(Appointment $appointment, Carbon $rescheduleAt, ?int $currentMakeUpId): void
    {
        if (! $rescheduleAt->isFuture()) {
            throw ValidationException::withMessages([
                'reschedule_time' => 'O novo dia e horário do atendimento precisam estar no futuro.',
            ])->errorBag('attendance');
        }

        $clashes = Appointment::query()
            ->where('sheet_id', $appointment->sheet_id)
            ->when($currentMakeUpId, fn ($query) => $query->whereKeyNot($currentMakeUpId))
            ->whereDate('start_at', '<=', $rescheduleAt->toDateString())
            ->whereDate('end_at', '>=', $rescheduleAt->toDateString())
            ->get()
            ->contains(fn (Appointment $other): bool => $other->occursOn($rescheduleAt->copy()->startOfDay())
                && $other->start_at->format('H:i') === $rescheduleAt->format('H:i'));

        if ($clashes) {
            throw ValidationException::withMessages([
                'reschedule_time' => 'O aluno já tem um atendimento neste dia e horário.',
            ])->errorBag('attendance');
        }
    }

    /**
     * Removes the make-up appointment linked to an occurrence, unless attendance was already recorded on it.
     */
    private function discardReschedule(AppointmentOccurrence $occurrence): void
    {
        $makeUp = $occurrence->rescheduledAppointment;

        if ($makeUp && ! $makeUp->occurrences()->exists()) {
            $makeUp->delete();
        }

        if ($occurrence->rescheduled_appointment_id !== null) {
            $occurrence->update(['rescheduled_appointment_id' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function appointmentAttributes(AppointmentRequest $request): array
    {
        $validated = $request->validated();

        $firstOccurrence = today()->setTimeFromTimeString($validated['appointment_time']);

        while ($firstOccurrence->dayOfWeek !== (int) $validated['weekday']) {
            $firstOccurrence = $firstOccurrence->addDay();
        }

        if ($firstOccurrence->isPast()) {
            $firstOccurrence = $firstOccurrence->addWeek();
        }

        $endAt = Carbon::parse($validated['end_date'])
            ->setTimeFromTimeString($validated['appointment_time']);

        if ($firstOccurrence->gt($endAt)) {
            throw ValidationException::withMessages([
                'end_date' => 'A data final deve incluir pelo menos um atendimento no dia da semana selecionado.',
            ]);
        }

        unset($validated['end_date'], $validated['appointment_time']);

        return [
            ...$validated,
            'start_at' => $firstOccurrence,
            'end_at' => $endAt,
        ];
    }
}
