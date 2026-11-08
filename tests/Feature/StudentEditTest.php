<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_form_is_filled_with_the_student_data(): void
    {
        $student = $this->createStudent();

        $this->actingAs(User::factory()->create())
            ->get(route('students.edit', $student))
            ->assertOk()
            ->assertSee('value="Maria Souza"', false)
            ->assertSee('value="15/03/1958"', false)
            ->assertSee('<option value="Casado(a)" selected', false)
            ->assertSee(route('students.update', $student), false);
    }

    public function test_student_can_be_updated(): void
    {
        $student = $this->createStudent();

        $this->actingAs(User::factory()->create())
            ->put(route('students.update', $student), $this->formData([
                'name' => 'Maria Souza Lima',
                'date_birth' => '16/03/1958',
                'city' => 'Uberlândia',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('students.index'));

        $student->refresh();

        $this->assertSame('Maria Souza Lima', $student->name);
        $this->assertSame('1958-03-16', $student->date_birth->toDateString());
        $this->assertSame('Uberlândia', $student->city);
    }

    public function test_student_keeps_own_cpf_and_email_but_cannot_take_another_students(): void
    {
        $student = $this->createStudent();
        $other = $this->createStudent(['document_number' => '111.444.777-35', 'email' => 'outro@example.com']);

        $this->actingAs(User::factory()->create())
            ->put(route('students.update', $student), $this->formData())
            ->assertSessionHasNoErrors();

        $this->actingAs(User::factory()->create())
            ->put(route('students.update', $student), $this->formData([
                'document_number' => $other->document_number,
                'email' => $other->email,
            ]))
            ->assertSessionHasErrors(['document_number', 'email']);
    }

    public function test_student_list_links_to_edit(): void
    {
        $student = $this->createStudent();

        $this->actingAs(User::factory()->create())
            ->get(route('students.index'))
            ->assertSee(route('students.edit', $student), false)
            ->assertSee(route('students.pdf'), false); // professores também exportam o PDF de todos os alunos

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('students.index'))
            ->assertSee(route('students.pdf'), false);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function formData(array $overrides = []): array
    {
        return [
            'name' => 'Maria Souza',
            'document_number' => '529.982.247-25',
            'email' => 'maria@example.com',
            'phone' => '(11) 98765-4321',
            'date_birth' => '15/03/1958',
            'gender' => 'Feminino',
            'occupation' => 'Professora',
            'is_retired' => '1',
            'marital_status' => 'Casado(a)',
            'education_level' => 'Superior completo',
            'social_class' => 'De 10 a 20 salários mínimos',
            ...$overrides,
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createStudent(array $overrides = []): Student
    {
        return Student::query()->create([
            ...$this->formData(),
            'date_birth' => '1958-03-15',
            'is_retired' => true,
            ...$overrides,
        ]);
    }
}
