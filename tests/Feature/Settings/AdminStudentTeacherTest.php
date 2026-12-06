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

class AdminStudentTeacherTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_page_shows_at_most_eight_students(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->createStudents(9);

        $this->get(route('admin.index'))
            ->assertOk()
            ->assertViewHas('students', fn ($students) => $students->count() === 8 && $students->total() === 9);
    }

    public function test_students_can_be_searched_by_name_or_document(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->createStudent(['name' => 'Ana Específica', 'document_number' => '11122233344']);
        $this->createStudent(['name' => 'Bruno Diferente', 'document_number' => '99988877766']);

        $this->get(route('admin.index', ['search' => 'Ana Específica']))
            ->assertSee('11122233344')
            ->assertDontSee('99988877766');

        $this->get(route('admin.index', ['search' => '99988877766']))
            ->assertSee('Bruno Diferente')
            ->assertDontSee('Ana Específica');
    }

    public function test_teacher_assigned_to_a_student_can_be_changed(): void
    {
        $currentTeacher = User::factory()->create();
        $newTeacher = User::factory()->create();
        $student = $this->createStudent();
        $sheet = Sheet::create(['student_id' => $student->id, 'user_id' => $currentTeacher->id]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('admin.students.teacher.update', $student), [
                'teacher_id' => $newTeacher->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.index'));

        $this->assertSame($newTeacher->id, $sheet->fresh()->user_id);
    }

    public function test_teacher_can_be_assigned_when_student_has_no_sheet(): void
    {
        $teacher = User::factory()->create();
        $student = $this->createStudent();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('admin.students.teacher.update', $student), [
                'teacher_id' => $teacher->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('sheets', [
            'student_id' => $student->id,
            'user_id' => $teacher->id,
        ]);
    }

    /**
     * @return list<Student>
     */
    private function createStudents(int $count): array
    {
        $students = [];

        foreach (range(1, $count) as $index) {
            $students[] = $this->createStudent([
                'name' => "Aluno {$index}",
                'document_number' => str_pad((string) $index, 11, '0', STR_PAD_LEFT),
                'email' => "aluno{$index}@example.com",
            ]);
        }

        return $students;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createStudent(array $attributes = []): Student
    {
        return Student::create(array_merge([
            'name' => 'Aluno Teste',
            'document_number' => fake()->unique()->numerify('###########'),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '11999999999',
            'date_birth' => '2000-01-01',
            'gender_id' => Gender::idFor('Outro'),
            'occupation' => 'Estudante',
            'retirement_status_id' => RetirementStatus::idFor('Não'),
            'marital_status_id' => MaritalStatus::idFor('Solteiro(a)'),
            'education_level_id' => EducationLevel::idFor('Superior completo'),
            'income_range_id' => IncomeRange::idFor('De 4 a 10 salários mínimos'),
        ], $attributes));
    }
}
