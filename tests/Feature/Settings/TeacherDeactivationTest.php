<?php

namespace Tests\Feature\Settings;

use App\Models\EducationLevel;
use App\Models\Gender;
use App\Models\IncomeRange;
use App\Models\MaritalStatus;
use App\Models\RetirementStatus;
use App\Models\Sheet;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherDeactivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_deactivates_a_teacher_who_can_no_longer_sign_in(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->create(['name' => 'Bruno Lima', 'email' => 'bruno@example.com']);

        $this->actingAs($admin)
            ->patch(route('teachers.deactivate', $teacher))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'A conta de Bruno Lima foi desativada. Os alunos dela continuam vinculados até serem transferidos.');

        $this->assertFalse($teacher->fresh()->isActive());

        auth()->logout();
        $this->post(route('login.store'), ['email' => 'bruno@example.com', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Esta conta foi desativada. Procure um administrador da clínica.']);
        $this->assertGuest();
    }

    public function test_wrong_password_on_a_deactivated_account_does_not_reveal_that_it_exists(): void
    {
        User::factory()->create(['email' => 'bruno@example.com', 'deactivated_at' => now()]);

        $this->post(route('login.store'), ['email' => 'bruno@example.com', 'password' => 'senha-errada'])
            ->assertSessionHasErrors('email');

        $this->assertStringNotContainsString('desativada', session('errors')->first('email'));
    }

    public function test_a_logged_in_teacher_is_signed_out_on_the_next_request_after_deactivation(): void
    {
        $teacher = User::factory()->create();
        $this->actingAs($teacher)->get(route('students.index'))->assertOk();

        $teacher->update(['deactivated_at' => now()]);

        $this->get(route('students.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_reactivated_teacher_can_sign_in_again(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->create(['email' => 'bruno@example.com', 'deactivated_at' => now()]);

        $this->actingAs($admin)->patch(route('teachers.activate', $teacher))->assertSessionHasNoErrors();
        $this->assertTrue($teacher->fresh()->isActive());

        auth()->logout();
        $this->post(route('login.store'), ['email' => 'bruno@example.com', 'password' => 'password'])
            ->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($teacher->fresh());
    }

    public function test_admin_cannot_deactivate_own_account_and_teachers_cannot_deactivate_anyone(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->create();

        $this->actingAs($admin)->patch(route('teachers.deactivate', $admin))->assertSessionHasErrors('account');
        $this->assertTrue($admin->fresh()->isActive());

        $this->actingAs($teacher)->patch(route('teachers.deactivate', $admin))->assertForbidden();
        $this->actingAs($teacher)->patch(route('teachers.activate', $teacher))->assertForbidden();
        $this->assertTrue($admin->fresh()->isActive());
    }

    public function test_deactivated_teacher_keeps_students_but_cannot_receive_new_ones(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->create(['name' => 'Bruno Lima']);
        $student = Student::query()->create([
            'name' => 'Maria Souza', 'document_number' => '52998224725', 'email' => 'maria@example.com',
            'phone' => '11987654321', 'date_birth' => '1958-03-15', 'gender_id' => Gender::idFor('Feminino'), 'occupation' => 'Professora',
            'retirement_status_id' => RetirementStatus::idFor('Sim'), 'marital_status_id' => MaritalStatus::idFor('Casado(a)'), 'education_level_id' => EducationLevel::idFor('Superior completo'),
            'income_range_id' => IncomeRange::idFor('De 2 a 4 salários mínimos'),
        ]);
        $sheet = Sheet::query()->create(['student_id' => $student->id, 'user_id' => $teacher->id]);

        $this->actingAs($admin)->patch(route('teachers.deactivate', $teacher));
        $this->assertSame($teacher->id, $sheet->fresh()->user_id);

        $other = Student::query()->create([...$student->only(['phone', 'gender_id', 'occupation', 'retirement_status_id', 'marital_status_id', 'education_level_id', 'income_range_id']),
            'name' => 'João Pereira', 'document_number' => '11144477735', 'email' => 'joao@example.com', 'date_birth' => '1960-01-01']);

        $this->actingAs($admin)
            ->patch(route('admin.students.teacher.update', $other), ['teacher_id' => $teacher->id])
            ->assertSessionHasErrors('teacher_id');

        $this->actingAs($admin)
            ->get(route('admin.index'))
            ->assertDontSee('<option value="'.$teacher->id.'"', false);
    }

    public function test_teacher_list_shows_status_and_actions(): void
    {
        $admin = User::factory()->admin()->create();
        $active = User::factory()->create();
        $inactive = User::factory()->create(['deactivated_at' => '2026-11-01 10:00:00']);

        $this->actingAs($admin)
            ->get(route('teachers.index'))
            ->assertOk()
            ->assertSee(route('teachers.deactivate', ['user' => $active, 'page' => 1]), false)
            ->assertSee(route('teachers.activate', ['user' => $inactive, 'page' => 1]), false)
            ->assertSee('Desativado em 01/11/2026')
            ->assertDontSee(route('teachers.deactivate', ['user' => $admin, 'page' => 1]), false);
    }
}
