<?php

namespace Tests\Feature;

use App\Models\Appointment;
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
use Tests\TestCase;

class SharedAccessAndRolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-11 12:00:00'); // quarta-feira
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_every_teacher_sees_and_manages_the_whole_calendar(): void
    {
        $owner = User::factory()->create(['name' => 'Ana Responsável']);
        $colleague = User::factory()->create();
        $sheet = $this->sheet($owner);

        $appointment = Appointment::query()->create([
            'sheet_id' => $sheet->id, 'start_at' => '2026-11-11 08:00:00', 'end_at' => '2026-12-30 08:00:00',
            'weekday' => Carbon::WEDNESDAY, 'status' => Appointment::STATUS_SCHEDULED,
            'category' => Appointment::CATEGORY_TRAINING, 'comment' => 'Treino',
        ]);

        $this->actingAs($colleague)
            ->get(route('appointments.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('Maria Souza')
            ->assertSee('Prof. Ana Responsável')
            ->assertSee('Maria Souza — Prof. Ana Responsável');

        $this->actingAs($colleague)
            ->patch(route('appointments.occurrences.update', [$appointment, '2026-11-11']), ['status' => Appointment::STATUS_PRESENT])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('appointment_occurrences', ['appointment_id' => $appointment->id, 'status' => Appointment::STATUS_PRESENT]);

        $this->actingAs($colleague)
            ->post(route('appointments.store'), [
                'sheet_id' => $sheet->id, 'weekday' => Carbon::FRIDAY, 'appointment_time' => '10:00',
                'end_date' => '30/12/2026', 'category' => Appointment::CATEGORY_TRAINING, 'comment' => 'Treino extra',
            ])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, Appointment::query()->count());

        $this->actingAs($colleague)
            ->delete(route('appointments.destroy', $appointment))
            ->assertSessionHasNoErrors();
        $this->assertSoftDeleted($appointment);
    }

    public function test_only_admins_transfer_students_and_register_teachers(): void
    {
        $teacher = User::factory()->create();
        $sheet = $this->sheet(User::factory()->create());

        $this->actingAs($teacher)
            ->patch(route('admin.students.teacher.update', $sheet->student), ['teacher_id' => $teacher->id])
            ->assertForbidden();
        $this->actingAs($teacher)->post(route('teachers.store'), [])->assertForbidden();

        $this->assertNotSame($teacher->id, $sheet->fresh()->user_id);
    }

    public function test_admin_can_promote_a_teacher_and_demote_an_admin(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $teacher = User::factory()->create(['name' => 'Bruno Lima']);

        $this->actingAs($teacher)->get(route('teachers.index'))->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('teachers.role.update', $teacher), ['role' => User::ROLE_ADMIN])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Bruno Lima agora é administrador.');

        $this->assertTrue($teacher->fresh()->isAdmin());
        $this->actingAs($teacher->fresh())->get(route('teachers.index'))->assertOk();

        $this->actingAs($admin)
            ->patch(route('teachers.role.update', $teacher), ['role' => User::ROLE_TEACHER])
            ->assertSessionHasNoErrors();

        $this->assertFalse($teacher->fresh()->isAdmin());
        $this->actingAs($teacher->fresh())->get(route('teachers.index'))->assertForbidden();
    }

    public function test_teacher_cannot_change_roles(): void
    {
        $teacher = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($teacher)
            ->patch(route('teachers.role.update', $other), ['role' => User::ROLE_ADMIN])
            ->assertForbidden();
        $this->actingAs($teacher)
            ->patch(route('teachers.role.update', $teacher), ['role' => User::ROLE_ADMIN])
            ->assertForbidden();

        $this->assertFalse($other->fresh()->isAdmin());
        $this->assertFalse($teacher->fresh()->isAdmin());
    }

    public function test_admin_cannot_change_own_role_or_set_an_unknown_one(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $teacher = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('teachers.role.update', $admin), ['role' => User::ROLE_TEACHER])
            ->assertSessionHasErrors('role');
        $this->assertTrue($admin->fresh()->isAdmin());

        $this->actingAs($admin)
            ->patch(route('teachers.role.update', $teacher), ['role' => 'superuser'])
            ->assertSessionHasErrors('role');
    }

    public function test_teacher_list_shows_the_role_selector_except_for_the_own_account(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $teacher = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('teachers.index'))
            ->assertOk()
            ->assertSee(route('teachers.role.update', ['user' => $teacher, 'page' => 1]), false)
            ->assertDontSee(route('teachers.role.update', ['user' => $admin, 'page' => 1]), false)
            ->assertSee('Esta é a sua conta.');
    }

    private function sheet(User $owner): Sheet
    {
        $student = Student::query()->create([
            'name' => 'Maria Souza', 'document_number' => '52998224725', 'email' => 'maria@example.com',
            'phone' => '11987654321', 'date_birth' => '1958-03-15', 'gender_id' => Gender::idFor('Feminino'), 'occupation' => 'Professora',
            'retirement_status_id' => RetirementStatus::idFor('Sim'), 'marital_status_id' => MaritalStatus::idFor('Casado(a)'), 'education_level_id' => EducationLevel::idFor('Superior completo'),
            'income_range_id' => IncomeRange::idFor('De 2 a 4 salários mínimos'),
        ]);

        return Sheet::query()->create(['student_id' => $student->id, 'user_id' => $owner->id]);
    }
}
