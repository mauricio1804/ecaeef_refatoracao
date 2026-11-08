<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeacherManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_teacher_management(): void
    {
        $this->get(route('teachers.index'))->assertRedirect(route('login'));
        $this->post(route('teachers.store'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_teacher_management(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('teachers.index'))
            ->assertOk()
            ->assertSee('Professores')
            ->assertSee('Cadastrar professor');
    }

    public function test_authenticated_user_can_register_a_teacher(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $response = $this->post(route('teachers.store'), [
            'name' => 'Maria Professora',
            'email' => 'maria@example.com',
            'document_number' => '12345678909',
            'phone' => '11987654321',
            'date_birth' => '20/05/1990',
            'role' => 'teacher',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('teachers.index'));

        $teacher = User::where('email', 'maria@example.com')->firstOrFail();

        $this->assertSame('Maria Professora', $teacher->name);
        $this->assertTrue(Hash::check('password', $teacher->password));
    }

    public function test_teacher_registration_requires_unique_email_and_document(): void
    {
        $existingTeacher = User::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('teachers.store'), [
                'name' => 'Outro Professor',
                'email' => $existingTeacher->email,
                'document_number' => $existingTeacher->document_number,
                'phone' => '11988888888',
                'date_birth' => '10/10/1992',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionHasErrors(['email', 'document_number']);
    }
}
