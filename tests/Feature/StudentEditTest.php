<?php

namespace Tests\Feature;

use App\Models\EducationLevel;
use App\Models\Gender;
use App\Models\IncomeRange;
use App\Models\MaritalStatus;
use App\Models\RetirementStatus;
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
            ->assertSee('<option value="'.MaritalStatus::idFor('Casado(a)').'" selected', false)
            ->assertSee('value="529.982.247-25"', false)
            ->assertSee('value="(11) 98765-4321"', false)
            ->assertSee(route('students.update', $student), false);
    }

    public function test_create_form_has_cpf_mask_email_placeholder_complement_and_lookup_options(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('students.create'))
            ->assertOk()
            ->assertSee('data-cpf-mask', false)
            ->assertSee('data-phone-mask', false)
            ->assertSee('placeholder="000.000.000-00"', false)
            ->assertSee('placeholder="nome@exemplo.com"', false)
            ->assertSee('name="complement"', false)
            ->assertSee('<option value="'.MaritalStatus::idFor('Outro').'"', false)
            ->assertSee('<option value="'.RetirementStatus::idFor('Sim').'"', false);
    }

    public function test_masked_cpf_is_saved_as_digits_with_normalized_profile_and_complement(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('students.store'), $this->formData([
                'marital_status_id' => MaritalStatus::idFor('Outro'),
                'complement' => 'Apto 12, bloco B',
            ]))
            ->assertSessionHasNoErrors();

        $student = Student::query()->sole();

        $this->assertSame('52998224725', $student->document_number);
        $this->assertSame('Apto 12, bloco B', $student->complement);
        $this->assertSame('Outro', $student->maritalStatus->name);
        $this->assertSame('Feminino', $student->gender->name);
        $this->assertSame('Superior completo', $student->educationLevel->name);
        $this->assertSame('De 10 a 20 salários mínimos', $student->incomeRange->name);
        $this->assertTrue($student->isRetired());
    }

    public function test_phone_saved_without_formatting_is_shown_with_the_mask(): void
    {
        $student = $this->createStudent(['phone' => '1134567890', 'emergency_contact_name' => 'João Souza', 'emergency_contact_phone' => '11912345678']);

        $this->actingAs(User::factory()->create())
            ->get(route('students.edit', $student))
            ->assertSee('value="(11) 3456-7890"', false)
            ->assertSee('value="(11) 91234-5678"', false);
    }

    public function test_profile_options_must_exist_in_their_tables(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('students.store'), $this->formData([
                'gender_id' => 999999,
                'retirement_status_id' => 999999,
                'marital_status_id' => 'Casado(a)',
            ]))
            ->assertSessionHasErrors(['gender_id', 'retirement_status_id', 'marital_status_id']);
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
            ...$this->formData(),
            'date_birth' => '1958-03-15',
            'retirement_status_id' => RetirementStatus::idFor('Sim'),
            ...$overrides,
        ]);
    }
}
