<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentOccurrence;
use App\Models\EducationLevel;
use App\Models\Gender;
use App\Models\IncomeRange;
use App\Models\MaritalStatus;
use App\Models\RetirementStatus;
use App\Models\Sheet;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AppointmentRescheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private Sheet $sheet;

    private Appointment $appointment;

    private Carbon $occurrenceDate;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-09 10:00:00'); // segunda-feira

        $this->teacher = User::factory()->create();
        $student = Student::query()->create([
            'name' => 'Maria Souza', 'document_number' => '52998224725', 'email' => 'maria@example.com',
            'phone' => '11987654321', 'date_birth' => '1958-03-15', 'gender_id' => Gender::idFor('Feminino'), 'occupation' => 'Professora',
            'retirement_status_id' => RetirementStatus::idFor('Sim'), 'marital_status_id' => MaritalStatus::idFor('Casado(a)'), 'education_level_id' => EducationLevel::idFor('Superior completo'),
            'income_range_id' => IncomeRange::idFor('De 2 a 4 salários mínimos'),
        ]);
        $this->sheet = Sheet::query()->create(['student_id' => $student->id, 'user_id' => $this->teacher->id]);

        // Toda quarta-feira às 08:00, de 11/11 a 30/12.
        $this->occurrenceDate = Carbon::parse('2026-11-11');
        $this->appointment = Appointment::query()->create([
            'sheet_id' => $this->sheet->id,
            'start_at' => '2026-11-11 08:00:00',
            'end_at' => '2026-12-30 08:00:00',
            'weekday' => Carbon::WEDNESDAY,
            'status' => Appointment::STATUS_SCHEDULED,
            'category' => Appointment::CATEGORY_TRAINING,
            'comment' => 'Treino funcional',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_justified_absence_saves_note_and_creates_a_make_up_on_any_weekday_and_time(): void
    {
        $this->mark([
            'status' => Appointment::STATUS_JUSTIFIED_ABSENCE,
            'note' => 'Consulta médica',
            'reschedule' => '1',
            'reschedule_date' => '13/11/2026', // sexta-feira
            'reschedule_time' => '15:30',
        ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Falta justificada registrada e atendimento reagendado para 13/11/2026 às 15:30.');

        $occurrence = AppointmentOccurrence::query()->sole();
        $makeUp = $occurrence->rescheduledAppointment;

        $this->assertSame('Consulta médica', $occurrence->note);
        $this->assertSame('2026-11-13 15:30:00', $makeUp->start_at->toDateTimeString());
        $this->assertSame('2026-11-13 15:30:00', $makeUp->end_at->toDateTimeString());
        $this->assertSame(Carbon::FRIDAY, $makeUp->weekday);
        $this->assertSame($this->sheet->id, $makeUp->sheet_id);
        $this->assertSame(Appointment::CATEGORY_TRAINING, $makeUp->category);
        $this->assertTrue($makeUp->occursOn(Carbon::parse('2026-11-13')));
        $this->assertFalse($makeUp->occursOn(Carbon::parse('2026-11-20')));

        $this->actingAs($this->teacher)
            ->get(route('appointments.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('Reposição')
            ->assertSee('Reagendado: 13/11 15:30')
            ->assertSee('data-occurrence-note="Consulta médica"', false)
            ->assertSee('data-rescheduled-date="13/11/2026"', false);
    }

    public function test_saving_again_moves_the_same_make_up_instead_of_creating_another(): void
    {
        $this->mark($this->justifiedWithReschedule('13/11/2026', '15:30'));
        $this->mark($this->justifiedWithReschedule('14/11/2026', '09:00'))->assertSessionHasNoErrors();

        $this->assertSame(2, Appointment::query()->count());
        $this->assertSame('2026-11-14 09:00:00', AppointmentOccurrence::query()->sole()->rescheduledAppointment->start_at->toDateTimeString());
    }

    public function test_unchecking_reschedule_or_undoing_the_mark_removes_the_pending_make_up(): void
    {
        $this->mark($this->justifiedWithReschedule('13/11/2026', '15:30'));
        $this->mark(['status' => Appointment::STATUS_JUSTIFIED_ABSENCE, 'note' => 'Sem reposição'])->assertSessionHasNoErrors();

        $this->assertSame(1, Appointment::query()->count());
        $this->assertNull(AppointmentOccurrence::query()->sole()->rescheduled_appointment_id);

        $this->mark($this->justifiedWithReschedule('13/11/2026', '15:30'));
        $this->mark(['status' => Appointment::STATUS_SCHEDULED])->assertSessionHasNoErrors();

        $this->assertSame(1, Appointment::query()->count());
        $this->assertSame(0, AppointmentOccurrence::query()->count());
    }

    public function test_make_up_with_recorded_attendance_is_kept_when_the_original_mark_is_undone(): void
    {
        $this->mark($this->justifiedWithReschedule('13/11/2026', '15:30'));
        $makeUp = AppointmentOccurrence::query()->sole()->rescheduledAppointment;

        Carbon::setTestNow('2026-11-13 16:00:00');
        $this->actingAs($this->teacher)
            ->patch(route('appointments.occurrences.update', [$makeUp, '2026-11-13']), ['status' => Appointment::STATUS_PRESENT])
            ->assertSessionHasNoErrors();

        $this->mark(['status' => Appointment::STATUS_SCHEDULED]);

        $this->assertNotNull($makeUp->fresh());
        $this->assertDatabaseHas('appointment_occurrences', ['appointment_id' => $makeUp->id, 'status' => Appointment::STATUS_PRESENT]);
    }

    public function test_reschedule_requires_a_future_date_and_time_without_clashes(): void
    {
        $this->mark(['status' => Appointment::STATUS_JUSTIFIED_ABSENCE, 'reschedule' => '1'])
            ->assertSessionHasErrorsIn('attendance', ['reschedule_date', 'reschedule_time']);

        $this->mark($this->justifiedWithReschedule('09/11/2026', '09:00'))
            ->assertSessionHasErrorsIn('attendance', 'reschedule_time');

        $this->mark($this->justifiedWithReschedule('08/11/2026', '09:00'))
            ->assertSessionHasErrorsIn('attendance', 'reschedule_date');

        // Mesmo dia e horário de outro atendimento do aluno (aqui, a própria quarta seguinte).
        $this->mark($this->justifiedWithReschedule('18/11/2026', '08:00'))
            ->assertSessionHasErrorsIn('attendance', 'reschedule_time');

        $this->assertSame(0, AppointmentOccurrence::query()->count());
        $this->assertSame(1, Appointment::query()->count());
    }

    public function test_note_and_reschedule_are_ignored_for_other_statuses(): void
    {
        Carbon::setTestNow('2026-11-11 12:00:00');

        $this->mark([
            'status' => Appointment::STATUS_PRESENT,
            'note' => 'Não deve ser salva',
            'reschedule' => '1',
            'reschedule_date' => '13/11/2026',
            'reschedule_time' => '15:30',
        ])->assertSessionHasNoErrors();

        $occurrence = AppointmentOccurrence::query()->sole();
        $this->assertNull($occurrence->note);
        $this->assertNull($occurrence->rescheduled_appointment_id);
        $this->assertSame(1, Appointment::query()->count());
    }

    public function test_deleting_the_series_removes_its_pending_make_ups(): void
    {
        $this->mark($this->justifiedWithReschedule('13/11/2026', '15:30'));

        $this->actingAs($this->teacher)
            ->delete(route('appointments.destroy', $this->appointment))
            ->assertSessionHasNoErrors();

        $this->assertSame(0, Appointment::query()->count());
    }

    public function test_attendance_report_shows_note_and_new_date(): void
    {
        $this->mark([...$this->justifiedWithReschedule('13/11/2026', '15:30'), 'note' => 'Consulta médica']);

        $this->actingAs($this->teacher)
            ->get(route('sheets.index', [$this->sheet, 'tab' => 'attendance']))
            ->assertOk()
            ->assertSee('Consulta médica')
            ->assertSee('13/11/2026 15:30');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function mark(array $data): TestResponse
    {
        return $this->actingAs($this->teacher)->patch(
            route('appointments.occurrences.update', [$this->appointment, $this->occurrenceDate->toDateString()]),
            $data,
        );
    }

    /**
     * @return array<string, string|int>
     */
    private function justifiedWithReschedule(string $date, string $time): array
    {
        return [
            'status' => Appointment::STATUS_JUSTIFIED_ABSENCE,
            'reschedule' => '1',
            'reschedule_date' => $date,
            'reschedule_time' => $time,
        ];
    }
}
