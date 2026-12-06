<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\DailyRecord;
use App\Models\EducationLevel;
use App\Models\Gender;
use App\Models\IncomeRange;
use App\Models\MaritalStatus;
use App\Models\Questionnaire;
use App\Models\RetirementStatus;
use App\Models\Sheet;
use App\Models\Student;
use App\Models\User;
use App\Models\WaitingList;
use App\Questionnaires\AvaliacaoFuncionalQuestionnaire;
use App\Questionnaires\PerfilBioquimicoQuestionnaire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guards against forms accepting incoherent data (impossible dates, values out of range,
 * duplicated documents written in a different format, etc.).
 */
class FormCoherenceValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_cpf_is_unique_regardless_of_the_mask(): void
    {
        $this->createStudent(['document_number' => '529.982.247-25']);

        $this->actingAs(User::factory()->create())
            ->post(route('students.store'), $this->studentData([
                'document_number' => '52998224725',
                'email' => 'outra@example.com',
            ]))
            ->assertSessionHasErrors('document_number');
    }

    public function test_student_cpf_is_saved_with_digits_only(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('students.store'), $this->studentData())
            ->assertSessionHasNoErrors();

        $this->assertSame('52998224725', Student::query()->sole()->document_number);
    }

    public function test_student_must_be_at_least_15_years_old(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('students.store'), $this->studentData(['date_birth' => now()->subYears(14)->format('d/m/Y')]))
            ->assertSessionHasErrors('date_birth');

        $this->actingAs($user)
            ->post(route('students.store'), $this->studentData(['date_birth' => now()->subYears(15)->format('d/m/Y')]))
            ->assertSessionHasNoErrors();
    }

    public function test_waiting_list_phone_is_unique_regardless_of_the_mask(): void
    {
        $user = User::factory()->create();
        $payload = ['name' => 'Ana Lima', 'priority' => 1, 'phone' => '(11) 98765-4321'];

        $this->actingAs($user)->post(route('waitingLists.store'), $payload)->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->post(route('waitingLists.store'), [...$payload, 'name' => 'Outra Pessoa', 'phone' => '11987654321'])
            ->assertSessionHasErrors('phone');

        $existing = WaitingList::query()->sole();

        $this->actingAs($user)
            ->put(route('waitingLists.update', $existing), [...$payload, 'priority' => 2])
            ->assertSessionHasNoErrors();
    }

    public function test_pse_follows_the_configured_scale(): void
    {
        [$teacher, $sheet] = $this->sheet();

        $this->actingAs($teacher)
            ->post(route('dailyRecords.store', $sheet), [
                'pse' => DailyRecord::PSE_MAX + 1,
                'systolic_pressure' => 120,
                'diastolic_pressure' => 80,
                'max_heart_rate' => 150,
                'resting_heart_rate' => 70,
            ])
            ->assertSessionHasErrors('pse');
    }

    public function test_student_uses_new_education_and_income_options(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('students.store'), $this->studentData(['education_level_id' => 999999, 'income_range_id' => 999999]))
            ->assertSessionHasErrors(['education_level_id', 'income_range_id']);

        $this->actingAs($user)
            ->post(route('students.store'), $this->studentData([
                'education_level_id' => EducationLevel::idFor('Superior incompleto'),
                'income_range_id' => IncomeRange::idFor('Até 1 salário mínimo'),
            ]))
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->get(route('students.create'))
            ->assertSee('Renda mensal (pessoa ou família)')
            ->assertSee('De 2 a 4 salários mínimos')
            ->assertSee('Superior incompleto');
    }

    public function test_student_name_must_contain_letters(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('students.store'), $this->studentData(['name' => '12345']))
            ->assertSessionHasErrors('name');
    }

    public function test_emergency_contact_must_be_complete_and_different_from_student_phone(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('students.store'), $this->studentData(['emergency_contact_name' => 'João Souza']))
            ->assertSessionHasErrors('emergency_contact_phone');

        $this->actingAs($user)
            ->post(route('students.store'), $this->studentData([
                'emergency_contact_name' => 'João Souza',
                'emergency_contact_phone' => '11987654321',
            ]))
            ->assertSessionHasErrors('emergency_contact_phone');
    }

    public function test_teacher_cpf_is_unique_regardless_of_the_mask_and_teacher_must_be_adult(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'document_number' => '529.982.247-25']);

        $this->actingAs($admin)
            ->post(route('teachers.store'), [
                'name' => 'Novo Professor',
                'email' => 'novo@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'document_number' => '52998224725',
                'phone' => '(11) 98765-4321',
                'date_birth' => now()->subYears(10)->format('d/m/Y'),
                'role' => User::ROLE_TEACHER,
            ])
            ->assertSessionHasErrors(['document_number', 'date_birth']);
    }

    public function test_daily_record_rejects_inverted_pressure_and_heart_rate(): void
    {
        [$teacher, $sheet] = $this->sheet();

        $this->actingAs($teacher)
            ->post(route('dailyRecords.store', $sheet), [
                'pse' => 8,
                'systolic_pressure' => 80,
                'diastolic_pressure' => 120,
                'max_heart_rate' => 60,
                'resting_heart_rate' => 90,
            ])
            ->assertSessionHasErrors(['systolic_pressure', 'max_heart_rate']);
    }

    public function test_health_records_reject_future_dates_and_dates_before_birth(): void
    {
        [$teacher, $sheet] = $this->sheet();
        $tomorrow = now()->addDay()->format('d/m/Y');

        $this->actingAs($teacher)
            ->post(route('consultasMedicas.store', $sheet), ['especialidade' => 'Cardiologia', 'data_aproximada' => $tomorrow, 'motivo' => 'Rotina'])
            ->assertSessionHasErrors('data_aproximada');

        $this->actingAs($teacher)
            ->post(route('examesAdicionais.store', $sheet), ['tipo_do_exame' => 'Sangue', 'data_exame' => '01/01/1950', 'resultados_principais' => 'Normal'])
            ->assertSessionHasErrors('data_exame');

        $this->actingAs($teacher)
            ->post(route('medicamentosContinuos.store', $sheet), [
                'nome_comercial' => 'Losartana', 'nome_cientifico' => 'Losartana potássica',
                'dosagem' => '50mg', 'posologia' => '1x ao dia', 'inicio' => $tomorrow,
            ])
            ->assertSessionHasErrors('inicio');
    }

    public function test_training_program_rejects_absurd_exercise_values(): void
    {
        [$teacher, $sheet] = $this->sheet();

        $this->actingAs($teacher)
            ->post(route('treinamentos.store', $sheet), [
                'started_at' => now()->format('d/m/Y'),
                'ended_at' => now()->addMonth()->format('d/m/Y'),
                'exercises' => [[
                    'name' => '123',
                    'series' => 5000,
                    'intensity' => 10,
                    'repetition_number' => 10,
                    'time_interval' => 100000,
                ]],
            ])
            ->assertSessionHasErrors(['exercises.0.name', 'exercises.0.series', 'exercises.0.time_interval']);
    }

    public function test_functional_assessment_rejects_values_out_of_physiological_range(): void
    {
        [$teacher, $sheet] = $this->sheet();
        $questionnaire = Questionnaire::query()->create(['name' => AvaliacaoFuncionalQuestionnaire::NAME]);

        $this->actingAs($teacher)
            ->post(route('avaliacao-funcional.store', [$sheet, $questionnaire]), [
                'pressaoArterialPAS' => 80,
                'pressaoArterialPAD' => 120,
                'saturacaoO2' => 'abc',
                'estaturaCm' => 99999,
                'gordura' => 150,
            ])
            ->assertSessionHasErrors(['pressaoArterialPAS', 'saturacaoO2', 'estaturaCm', 'gordura']);
    }

    public function test_biochemical_profile_requires_numeric_value_paired_with_a_past_date(): void
    {
        [$teacher, $sheet] = $this->sheet();
        $questionnaire = Questionnaire::query()->create(['name' => PerfilBioquimicoQuestionnaire::NAME]);

        $this->actingAs($teacher)
            ->post(route('perfil-bioquimico.store', [$sheet, $questionnaire]), [
                'glicemiaValorUm' => 'abc',
                'insulinaValorUm' => '12,5',
                'ctDataUm' => now()->addDay()->format('d/m/Y'),
                'ctValorUm' => '180',
            ])
            ->assertSessionHasErrors(['glicemiaValorUm', 'glicemiaDataUm', 'insulinaDataUm', 'ctDataUm'])
            ->assertSessionDoesntHaveErrors('insulinaValorUm');
    }

    public function test_future_occurrence_only_accepts_justified_absence(): void
    {
        [$teacher, $sheet] = $this->sheet();
        $next = today()->addWeek();

        $appointment = Appointment::query()->create([
            'sheet_id' => $sheet->id,
            'start_at' => $next->copy()->setTime(10, 0),
            'end_at' => $next->copy()->addMonth()->setTime(10, 0),
            'weekday' => $next->dayOfWeek,
            'status' => Appointment::STATUS_SCHEDULED,
            'category' => array_key_first(Appointment::categories()),
            'comment' => 'Treino',
        ]);

        $this->actingAs($teacher)
            ->patch(route('appointments.occurrences.update', [$appointment, $next->toDateString()]), [
                'status' => Appointment::STATUS_PRESENT,
            ])
            ->assertSessionHasErrorsIn('attendance', 'status');

        $this->assertDatabaseCount('appointment_occurrences', 0);

        // The refusal must be visible on the calendar, and future occurrences are flagged in the page.
        $this->actingAs($teacher)
            ->from(route('appointments.index', ['month' => $next->format('Y-m')]))
            ->followingRedirects()
            ->patch(route('appointments.occurrences.update', [$appointment, $next->toDateString()]), [
                'status' => Appointment::STATUS_PRESENT,
            ])
            ->assertSee('Para um atendimento que ainda não aconteceu, só é possível registrar falta justificada.')
            ->assertSee('data-appointment-future="1"', false);

        $this->actingAs($teacher)
            ->patch(route('appointments.occurrences.update', [$appointment, $next->toDateString()]), [
                'status' => Appointment::STATUS_JUSTIFIED_ABSENCE,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('appointment_occurrences', [
            'appointment_id' => $appointment->id,
            'appointment_date' => $next->toDateString(),
            'status' => Appointment::STATUS_JUSTIFIED_ABSENCE,
        ]);
    }

    public function test_attendance_mark_can_be_undone(): void
    {
        [$teacher, $sheet] = $this->sheet();
        $next = today()->addWeek();

        $appointment = Appointment::query()->create([
            'sheet_id' => $sheet->id,
            'start_at' => $next->copy()->setTime(10, 0),
            'end_at' => $next->copy()->addMonth()->setTime(10, 0),
            'weekday' => $next->dayOfWeek,
            'status' => Appointment::STATUS_SCHEDULED,
            'category' => array_key_first(Appointment::categories()),
            'comment' => 'Treino',
        ]);
        $url = route('appointments.occurrences.update', [$appointment, $next->toDateString()]);

        $this->actingAs($teacher)->patch($url, ['status' => Appointment::STATUS_JUSTIFIED_ABSENCE]);
        $this->assertDatabaseCount('appointment_occurrences', 1);

        // "Desfazer marcação" submits status = Agendado (the button value comes after the radios, so it wins).
        $this->actingAs($teacher)
            ->patch($url, ['status' => Appointment::STATUS_SCHEDULED])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Marcação desfeita. O atendimento voltou a ficar como agendado.');

        $this->assertDatabaseCount('appointment_occurrences', 0);

        $this->actingAs($teacher)
            ->get(route('appointments.index', ['month' => $next->format('Y-m')]))
            ->assertSee('Desfazer marcação')
            ->assertSee('data-appointment-status="'.Appointment::STATUS_SCHEDULED.'"', false);
    }

    public function test_equipment_loan_cannot_start_in_the_future(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('equipmentLoans.store'), [
                'loanee_name' => 'Carlos Lima',
                'loanee_cpf' => '529.982.247-25',
                'loanee_phone' => '(11) 98765-4321',
                'loaned_at' => now()->addDays(3)->format('d/m/Y H:i'),
                'due_at' => now()->addDays(5)->format('d/m/Y H:i'),
                'items' => [],
            ])
            ->assertSessionHasErrors('loaned_at');
    }

    /**
     * @return array{0: User, 1: Sheet}
     */
    private function sheet(): array
    {
        $teacher = User::factory()->create();
        $sheet = Sheet::query()->create([
            'student_id' => $this->createStudent()->id,
            'user_id' => $teacher->id,
        ]);

        return [$teacher, $sheet];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function studentData(array $overrides = []): array
    {
        return [
            'name' => 'Maria Souza',
            'document_number' => '529.982.247-25',
            'email' => 'maria@example.com',
            'phone' => '(11) 98765-4321',
            'date_birth' => '15/03/1958',
            'gender_id' => Gender::idFor('Feminino'),
            'occupation' => 'Professora',
            'retirement_status_id' => RetirementStatus::idFor('Sim'),
            'marital_status_id' => MaritalStatus::idFor('Casado(a)'),
            'education_level_id' => EducationLevel::idFor('Superior completo'),
            'income_range_id' => IncomeRange::idFor('De 10 a 20 salários mínimos'),
            ...$overrides,
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createStudent(array $overrides = []): Student
    {
        return Student::query()->create([
            ...$this->studentData(),
            'date_birth' => '1958-03-15',
            'retirement_status_id' => RetirementStatus::idFor('Sim'),
            ...$overrides,
        ]);
    }
}
