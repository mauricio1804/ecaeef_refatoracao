<?php

namespace Tests\Feature;

use App\Http\Controllers\ExportController;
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
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentExportAndCalendarFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_spreadsheet_has_every_student_with_accents_and_excel_friendly_format(): void
    {
        $teacher = User::factory()->create(['name' => 'Ana Responsável']);
        $student = $this->student('Maria Conceição', '52998224725');
        Sheet::query()->create(['student_id' => $student->id, 'user_id' => $teacher->id]);
        $this->student('João Pereira', '11144477735');

        $response = $this->actingAs($teacher)->get(route('students.spreadsheet'));
        $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        // Lê como o Excel: separador ";" e aspas em volta dos valores com espaço.
        $rows = array_map(fn (string $line) => str_getcsv($line, ';', '"', ''), array_values(array_filter(explode("\n", substr($csv, 3)))));
        $this->assertCount(3, $rows);
        $this->assertSame(['Nome', 'CPF', 'Nascimento', 'Idade', 'E-mail'], array_slice($rows[0], 0, 5));
        $this->assertSame(['João Pereira', '11144477735', '15/03/1958'], array_slice($rows[1], 0, 3));
        $this->assertSame(['Maria Conceição', '52998224725'], array_slice($rows[2], 0, 2));
        $this->assertSame('Ana Responsável', end($rows[2]));
        $this->assertCount(23, $rows[2]); // inclui a coluna Complemento
        $this->assertStringContainsString('attachment; filename=alunos-', $response->headers->get('Content-Disposition'));
    }

    public function test_spreadsheet_respects_the_search_and_neutralizes_formulas(): void
    {
        $this->student('Maria Conceição', '52998224725', ['occupation' => '=HYPERLINK("http://x")']);
        $this->student('João Pereira', '11144477735');

        $csv = $this->actingAs(User::factory()->create())
            ->get(route('students.spreadsheet', ['search' => 'Maria']))
            ->streamedContent();

        $this->assertStringContainsString('Maria Conceição', $csv);
        $this->assertStringNotContainsString('João Pereira', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_pdf_is_refused_above_the_limit_and_suggests_search_or_spreadsheet(): void
    {
        $now = now()->toDateTimeString();
        $rows = [];
        for ($i = 1; $i <= ExportController::MAX_STUDENTS_PDF + 1; $i++) {
            $rows[] = [...$this->studentData("Aluno {$i}", (string) (10000000000 + $i)), 'date_birth' => '1958-03-15', 'retirement_status_id' => RetirementStatus::idFor('Sim'), 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('students')->insert($rows);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('students.pdf'))
            ->assertRedirect(route('students.index'))
            ->assertSessionHasErrors('export');

        // Como no navegador: clica no PDF, é redirecionado para a lista e vê a mensagem.
        $this->actingAs($user)
            ->followingRedirects()
            ->get(route('students.pdf'))
            ->assertSee('O PDF aceita até '.ExportController::MAX_STUDENTS_PDF.' alunos e esta lista tem '.(ExportController::MAX_STUDENTS_PDF + 1).'.');

        // Filtrando abaixo do limite, o PDF sai normalmente.
        $this->actingAs($user)
            ->get(route('students.pdf', ['search' => 'Aluno 10']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_student_list_shows_both_export_buttons_with_the_current_search(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('students.index', ['search' => 'Maria']))
            ->assertSee(route('students.spreadsheet', ['search' => 'Maria']), false)
            ->assertSee(route('students.pdf', ['search' => 'Maria']), false)
            ->assertSee('Planilha (Excel)');
    }

    public function test_calendar_filters_by_teacher_and_remembers_the_choice(): void
    {
        Carbon::setTestNow('2026-11-11 10:00:00');
        $ana = User::factory()->create(['name' => 'Ana Professora']);
        $bruno = User::factory()->create(['name' => 'Bruno Professor']);
        $this->appointmentFor($ana, 'Aluno da Ana', '52998224725');
        $this->appointmentFor($bruno, 'Aluno do Bruno', '11144477735');

        $this->actingAs($ana)
            ->get(route('appointments.index', ['month' => '2026-11']))
            ->assertSee('Aluno da Ana')
            ->assertSee('Aluno do Bruno');

        $this->actingAs($ana)
            ->get(route('appointments.index', ['month' => '2026-11', 'teacher' => 'mine']))
            ->assertSee('Aluno da Ana')
            ->assertDontSee('data-student-name="Aluno do Bruno"', false)
            ->assertSee('· meus alunos');

        // Sem o parâmetro (ex.: depois de trocar de mês ou salvar uma presença) o filtro continua.
        $this->actingAs($ana)
            ->get(route('appointments.index', ['month' => '2026-12']))
            ->assertSee('<option value="mine" selected', false);

        $this->actingAs($ana)
            ->get(route('appointments.index', ['month' => '2026-11', 'teacher' => (string) $bruno->id]))
            ->assertSee('data-student-name="Aluno do Bruno"', false)
            ->assertDontSee('data-student-name="Aluno da Ana"', false)
            ->assertSee('· Bruno Professor');

        $this->actingAs($ana)
            ->get(route('appointments.index', ['month' => '2026-11', 'teacher' => 'all']))
            ->assertSee('data-student-name="Aluno da Ana"', false)
            ->assertSee('data-student-name="Aluno do Bruno"', false);

        Carbon::setTestNow();
    }

    public function test_calendar_rejects_an_unknown_teacher(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('appointments.index', ['teacher' => '999999']))
            ->assertSessionHasErrors('teacher');
    }

    private function appointmentFor(User $teacher, string $studentName, string $cpf): void
    {
        $sheet = Sheet::query()->create(['student_id' => $this->student($studentName, $cpf)->id, 'user_id' => $teacher->id]);

        Appointment::query()->create([
            'sheet_id' => $sheet->id, 'start_at' => '2026-11-12 08:00:00', 'end_at' => '2026-11-12 08:00:00',
            'weekday' => Carbon::THURSDAY, 'status' => Appointment::STATUS_SCHEDULED,
            'category' => Appointment::CATEGORY_TRAINING, 'comment' => 'Treino',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function student(string $name, string $cpf, array $overrides = []): Student
    {
        return Student::query()->create([...$this->studentData($name, $cpf), 'date_birth' => '1958-03-15', 'retirement_status_id' => RetirementStatus::idFor('Sim'), ...$overrides]);
    }

    /**
     * @return array<string, mixed>
     */
    private function studentData(string $name, string $cpf): array
    {
        return [
            'name' => $name, 'document_number' => $cpf, 'email' => $cpf.'@example.com', 'phone' => '11987654321',
            'gender_id' => Gender::idFor('Feminino'), 'occupation' => 'Professora', 'marital_status_id' => MaritalStatus::idFor('Casado(a)'),
            'education_level_id' => EducationLevel::idFor('Superior completo'), 'income_range_id' => IncomeRange::idFor('De 2 a 4 salários mínimos'),
        ];
    }
}
