<?php

namespace Tests\Feature;

use App\Models\ConsultaMedica;
use App\Models\EducationLevel;
use App\Models\Estoque\Equipment;
use App\Models\Estoque\EquipmentLoan;
use App\Models\Gender;
use App\Models\IncomeRange;
use App\Models\MaritalStatus;
use App\Models\RetirementStatus;
use App\Models\Sheet;
use App\Models\Student;
use App\Models\TrainingProgram;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrazilianDateFormatTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_birth_date_is_typed_as_dd_mm_yyyy_and_stored_as_a_date(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('students.store'), $this->studentData(['date_birth' => '15/03/1958']))
            ->assertSessionHasNoErrors();

        $this->assertSame('1958-03-15', Student::query()->sole()->date_birth->toDateString());
    }

    public function test_iso_dates_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('students.store'), $this->studentData(['date_birth' => '1958-03-15']))
            ->assertSessionHasErrors('date_birth');
    }

    public function test_impossible_dates_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('students.store'), $this->studentData(['date_birth' => '31/02/1958']))
            ->assertSessionHasErrors('date_birth');
    }

    public function test_medical_appointment_store_and_update_share_the_same_rules(): void
    {
        $user = User::factory()->create();
        $sheet = $this->createSheet($user);
        $payload = ['especialidade' => 'Cardiologia', 'data_aproximada' => '05/06/2026', 'motivo' => 'Rotina'];

        $this->actingAs($user)->post(route('consultasMedicas.store', $sheet), $payload)->assertSessionHasNoErrors();
        $consulta = ConsultaMedica::query()->sole();
        $this->assertSame('2026-06-05', $consulta->data_aproximada->toDateString());

        $this->actingAs($user)
            ->put(route('consultasMedicas.update', [$sheet, $consulta]), [...$payload, 'data_aproximada' => '2026-06-05'])
            ->assertSessionHasErrors('data_aproximada');
    }

    public function test_training_end_date_cannot_be_before_start_date(): void
    {
        $user = User::factory()->create();
        $sheet = $this->createSheet($user);
        $exercise = ['name' => 'Agachamento', 'series' => 3, 'intensity' => 5, 'repetition_number' => 10, 'time_interval' => 60];

        $this->actingAs($user)
            ->post(route('treinamentos.store', $sheet), [
                'started_at' => '10/11/2026',
                'ended_at' => '01/11/2026',
                'exercises' => [$exercise],
            ])
            ->assertSessionHasErrors(['ended_at' => 'A previsão de término deve ser igual ou posterior à data de início.']);

        $this->actingAs($user)
            ->post(route('treinamentos.store', $sheet), [
                'started_at' => '01/11/2026',
                'ended_at' => '10/12/2026',
                'exercises' => [$exercise],
            ])
            ->assertSessionHasNoErrors();

        $program = TrainingProgram::query()->sole();
        $this->assertSame('2026-11-01 00:00:00', $program->started_at->toDateTimeString());
        $this->assertSame('2026-12-10 23:59:59', $program->ended_at->toDateTimeString());
    }

    public function test_equipment_loan_accepts_date_and_time_in_brazilian_format(): void
    {
        $equipment = Equipment::query()->create([
            'name' => 'Halter',
            'description' => 'Halter 2kg',
            'asset_number' => 'PAT-900',
            'stock_quantity' => 5,
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('equipmentLoans.store'), [
                'loanee_name' => 'Maria',
                'loanee_cpf' => '529.982.247-25',
                'loanee_phone' => '(11) 98765-4321',
                'loaned_at' => '29/08/2026 10:00',
                'due_at' => '30/08/2026 18:30',
                'items' => [$equipment->id => ['selected' => '1', 'equipment_id' => $equipment->id, 'quantity' => 1]],
            ])
            ->assertSessionHasNoErrors();

        $loan = EquipmentLoan::query()->sole();
        $this->assertSame('2026-08-29 10:00:00', $loan->loaned_at->toDateTimeString());
        $this->assertSame('2026-08-30 18:30:00', $loan->due_at->toDateTimeString());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function studentData(array $overrides = []): array
    {
        return [
            'name' => 'Aluno Datas',
            'document_number' => '529.982.247-25',
            'email' => 'datas@example.com',
            'phone' => '(11) 98765-4321',
            'gender_id' => Gender::idFor('Outro'),
            'occupation' => 'Aposentado',
            'retirement_status_id' => RetirementStatus::idFor('Sim'),
            'marital_status_id' => MaritalStatus::idFor('Casado(a)'),
            'education_level_id' => EducationLevel::idFor('Superior completo'),
            'income_range_id' => IncomeRange::idFor('De 4 a 10 salários mínimos'),
            ...$overrides,
        ];
    }

    private function createSheet(User $user): Sheet
    {
        $student = Student::query()->create([
            ...$this->studentData(),
            'date_birth' => '1958-03-15',
            'retirement_status_id' => RetirementStatus::idFor('Sim'),
        ]);

        return Sheet::query()->create(['user_id' => $user->id, 'student_id' => $student->id]);
    }
}
