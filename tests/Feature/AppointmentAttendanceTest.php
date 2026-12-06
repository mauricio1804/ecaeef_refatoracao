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
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AppointmentAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_appointment_is_scheduled_from_separate_end_date_and_time_fields(): void
    {
        Carbon::setTestNow('2026-08-31 10:00:00');
        $user = User::factory()->create();
        $sheet = $this->createSheet($user);

        $response = $this->actingAs($user)->post(route('appointments.store'), [
            'sheet_id' => $sheet->id,
            'end_date' => '30/09/2026',
            'appointment_time' => '08:30',
            'weekday' => Appointment::TUESDAY,
            'category' => Appointment::CATEGORY_TRAINING,
            'comment' => 'Atendimento semanal',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('appointments.index', ['month' => '2026-08']));

        $appointment = Appointment::query()->sole();

        $this->assertSame('2026-09-01 08:30', $appointment->start_at->format('Y-m-d H:i'));
        $this->assertSame('2026-09-30 08:30', $appointment->end_at->format('Y-m-d H:i'));
        $this->assertSame(Appointment::STATUS_SCHEDULED, $appointment->status);
    }

    public function test_appointment_end_date_cannot_be_before_today(): void
    {
        Carbon::setTestNow('2026-08-29 10:00:00');
        $user = User::factory()->create();
        $sheet = $this->createSheet($user);

        $response = $this->actingAs($user)->post(route('appointments.store'), [
            'sheet_id' => $sheet->id,
            'end_date' => '28/08/2026',
            'appointment_time' => '08:30',
            'weekday' => Appointment::MONDAY,
            'category' => Appointment::CATEGORY_TRAINING,
            'comment' => 'Atendimento inválido',
        ]);

        $response->assertSessionHasErrors('end_date');
        $this->assertDatabaseCount(Appointment::class, 0);
    }

    public function test_attendance_status_is_recorded_only_for_selected_occurrence(): void
    {
        $user = User::factory()->create();
        $sheet = $this->createSheet($user);
        $appointment = Appointment::query()->create([
            'sheet_id' => $sheet->id,
            'start_at' => '2026-09-01 08:00:00',
            'end_at' => '2026-09-30 09:00:00',
            'weekday' => Appointment::MONDAY,
            'status' => Appointment::STATUS_SCHEDULED,
            'category' => Appointment::CATEGORY_TRAINING,
            'comment' => 'Atendimento semanal',
        ]);

        $response = $this->actingAs($user)->patch(
            route('appointments.occurrences.update', [$appointment, '2026-09-07']),
            ['status' => Appointment::STATUS_PRESENT],
        );

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('appointments.index', ['month' => '2026-09']));

        $occurrence = AppointmentOccurrence::query()->sole();

        $this->assertSame($appointment->id, $occurrence->appointment_id);
        $this->assertSame('2026-09-07', $occurrence->appointment_date->toDateString());
        $this->assertSame(Appointment::STATUS_PRESENT, $occurrence->status);
        $this->assertFalse(AppointmentOccurrence::query()->whereDate('appointment_date', '2026-09-14')->exists());

        $this->get(route('appointments.index', ['month' => '2026-09']))
            ->assertOk()
            ->assertSee('bg-emerald-600', false)
            ->assertSee('Presente');
    }

    public function test_user_can_delete_the_entire_appointment_recurrence(): void
    {
        $user = User::factory()->create();
        $sheet = $this->createSheet($user);
        $appointment = Appointment::query()->create([
            'sheet_id' => $sheet->id,
            'start_at' => '2026-09-01 08:00:00',
            'end_at' => '2026-09-30 08:00:00',
            'weekday' => Appointment::MONDAY,
            'status' => Appointment::STATUS_SCHEDULED,
            'category' => Appointment::CATEGORY_TRAINING,
            'comment' => 'Recorrência que será excluída',
        ]);

        $response = $this->actingAs($user)->delete(route('appointments.destroy', $appointment), [
            'month' => '2026-09',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('appointments.index', ['month' => '2026-09']));

        $this->assertSoftDeleted($appointment);
        $this->assertSame(0, Appointment::query()->count());
    }

    private function createSheet(User $user): Sheet
    {
        $studentId = DB::table('students')->insertGetId([
            'name' => 'Estudante do calendário',
            'document_number' => 'DOC-ATTENDANCE-1',
            'email' => 'attendance@example.com',
            'phone' => '11999999999',
            'date_birth' => '2000-01-01',
            'gender_id' => Gender::idFor('Outro'),
            'occupation' => 'Estudante',
            'retirement_status_id' => RetirementStatus::idFor('Não'),
            'marital_status_id' => MaritalStatus::idFor('Solteiro(a)'),
            'education_level_id' => EducationLevel::idFor('Superior completo'),
            'income_range_id' => IncomeRange::idFor('De 4 a 10 salários mínimos'),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Sheet::query()->create([
            'user_id' => $user->id,
            'student_id' => $studentId,
        ]);
    }
}
