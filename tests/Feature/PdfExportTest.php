<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\EducationLevel;
use App\Models\Gender;
use App\Models\IncomeRange;
use App\Models\MaritalStatus;
use App\Models\Questionnaire;
use App\Models\QuestionnaireQuestion;
use App\Models\QuestionnaireResponse;
use App\Models\RetirementStatus;
use App\Models\Sheet;
use App\Models\Student;
use App\Models\User;
use App\Questionnaires\AnamneseQuestionnaire;
use App\Support\PdfExporter;
use Database\Seeders\AnamneseQuestionsSeeder;
use Database\Seeders\QuestionnaireSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Tests\TestCase;

class PdfExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_questionnaire_export_downloads_a_real_pdf(): void
    {
        [$user, $sheet] = $this->createSheet();
        $this->seed(QuestionnaireSeeder::class);
        $questionnaire = Questionnaire::query()->where('name', 'Exames Adicionais')->sole();

        $response = $this->actingAs($user)->get(route('assessments.pdf', [$sheet, $questionnaire]));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('attachment; filename="exames-adicionais-', $response->headers->get('Content-Disposition'));
    }

    public function test_anamnese_export_shows_answers_and_hides_follow_ups_answered_no(): void
    {
        $this->renderPdfsAsHtml();
        [$user, $sheet] = $this->createSheet();
        $this->seed([QuestionnaireSeeder::class, AnamneseQuestionsSeeder::class]);
        $questionnaire = Questionnaire::query()->where('name', AnamneseQuestionnaire::NAME)->sole();

        $this->answer($sheet, $questionnaire, ['saudeGeral' => 'Boa', 'caiu12Meses' => '0', 'quantasQuedas' => '7', 'jaDesistiu' => '1', 'motivoDesistencia' => 'Mudou de cidade']);

        $this->actingAs($user)->get(route('assessments.pdf', [$sheet, $questionnaire]))
            ->assertOk()
            ->assertSee('Anamnese')
            ->assertSee($sheet->student->name)
            ->assertSee('Boa')
            ->assertSee('Mudou de cidade')
            ->assertSee('Caiu nos últimos 12 meses?')
            ->assertDontSee('Se sim, qual a razão da queda?');
    }

    public function test_every_questionnaire_can_be_exported(): void
    {
        $this->renderPdfsAsHtml();
        [$user, $sheet] = $this->createSheet();
        $this->seed(QuestionnaireSeeder::class);
        $sheet->medicamentosContinuos()->create([
            'nome_comercial' => 'Losartana', 'nome_cientifico' => 'Losartana potássica',
            'dosagem' => '50mg', 'posologia' => '1x ao dia', 'inicio' => '2026-01-10',
        ]);

        foreach (Questionnaire::query()->get() as $questionnaire) {
            $this->actingAs($user)->get(route('assessments.pdf', [$sheet, $questionnaire]))
                ->assertOk()
                ->assertSee($questionnaire->name);
        }

        $medicamentos = Questionnaire::query()->where('name', 'Uso de Medicamentos Contínuos')->sole();
        $this->actingAs($user)->get(route('assessments.pdf', [$sheet, $medicamentos]))
            ->assertSee('Losartana potássica')
            ->assertSee('10/01/2026');
    }

    public function test_attendance_export_lists_held_appointments_with_totals_and_period_filter(): void
    {
        $this->renderPdfsAsHtml();
        [$user, $sheet] = $this->createSheet();
        $appointment = Appointment::query()->create([
            'sheet_id' => $sheet->id,
            'start_at' => '2026-09-01 09:00:00',
            'end_at' => '2026-12-31 09:00:00',
            'weekday' => 2,
            'status' => Appointment::STATUS_SCHEDULED,
            'category' => Appointment::CATEGORY_TRAINING,
            'comment' => 'Treino funcional',
        ]);
        $appointment->occurrences()->createMany([
            ['appointment_date' => '2026-09-01', 'status' => Appointment::STATUS_PRESENT],
            ['appointment_date' => '2026-09-08', 'status' => Appointment::STATUS_ABSENT],
            ['appointment_date' => '2026-09-15', 'status' => Appointment::STATUS_JUSTIFIED_ABSENCE],
            ['appointment_date' => '2026-10-06', 'status' => Appointment::STATUS_PRESENT],
        ]);

        $this->actingAs($user)->get(route('sheets.attendance.pdf', $sheet))
            ->assertOk()
            ->assertSee('Relatório de frequência')
            ->assertSee('01/09/2026')
            ->assertSee('Falta justificada')
            ->assertSee('50,0%')
            ->assertSee('Todo o período');

        $this->actingAs($user)->get(route('sheets.attendance.pdf', [$sheet, 'from' => '01/10/2026', 'to' => '31/10/2026']))
            ->assertOk()
            ->assertSee('01/10/2026 a 31/10/2026')
            ->assertSee('06/10/2026')
            ->assertDontSee('08/09/2026')
            ->assertSee('100,0%');

        $this->actingAs($user)->get(route('sheets.index', [$sheet, 'tab' => 'attendance']))
            ->assertOk()
            ->assertSee('Atendimentos realizados')
            ->assertSee('Treino funcional');
    }

    public function test_attendance_period_must_be_valid(): void
    {
        [$user, $sheet] = $this->createSheet();

        $this->actingAs($user)->get(route('sheets.attendance.pdf', [$sheet, 'from' => '31/10/2026', 'to' => '01/10/2026']))
            ->assertSessionHasErrors('to');
    }

    public function test_exports_respect_access_control(): void
    {
        [, $sheet] = $this->createSheet();
        $this->seed(QuestionnaireSeeder::class);
        $intruder = User::factory()->create();

        // Qualquer professor exporta os dados da ficha e o PDF com todos os alunos; visitantes não exportam nada.
        $this->actingAs($intruder)->get(route('sheets.attendance.pdf', $sheet))->assertOk();
        $this->actingAs($intruder)
            ->get(route('assessments.pdf', [$sheet, Questionnaire::query()->first()]))
            ->assertOk();
        $this->actingAs($intruder)->get(route('students.pdf'))->assertOk();

        auth()->logout();
        $this->get(route('students.pdf'))->assertRedirect(route('login'));
    }

    public function test_admin_can_export_all_students_with_their_data(): void
    {
        $this->renderPdfsAsHtml();
        [, $sheet] = $this->createSheet();

        $this->actingAs(User::factory()->admin()->create())->get(route('students.pdf'))
            ->assertOk()
            ->assertSee('Cadastro de alunos')
            ->assertSee($sheet->student->name)
            ->assertSee('529.982.247-25')
            ->assertSee($sheet->user->name);
    }

    private function renderPdfsAsHtml(): void
    {
        $this->app->instance(PdfExporter::class, new class extends PdfExporter
        {
            public function download(string $view, array $data, string $filename, string $orientation = 'portrait'): Response
            {
                return response(view($view, $data)->render());
            }
        });
    }

    /**
     * @param  array<string, string>  $answers  responses indexed by question key
     */
    private function answer(Sheet $sheet, Questionnaire $questionnaire, array $answers): void
    {
        foreach ($answers as $key => $response) {
            QuestionnaireResponse::query()->create([
                'sheet_id' => $sheet->id,
                'question_id' => QuestionnaireQuestion::query()->where('questionnaire_id', $questionnaire->id)->where('key', $key)->value('id'),
                'response' => $response,
            ]);
        }
    }

    /**
     * @return array{0: User, 1: Sheet}
     */
    private function createSheet(): array
    {
        $user = User::factory()->create();
        $student = Student::query()->create([
            'name' => 'Aluno Exportação',
            'document_number' => '529.982.247-25',
            'email' => 'exportacao@example.com',
            'phone' => '(11) 98765-4321',
            'date_birth' => '1958-03-15',
            'gender_id' => Gender::idFor('Outro'),
            'occupation' => 'Aposentado',
            'retirement_status_id' => RetirementStatus::idFor('Sim'),
            'marital_status_id' => MaritalStatus::idFor('Casado(a)'),
            'education_level_id' => EducationLevel::idFor('Superior completo'),
            'income_range_id' => IncomeRange::idFor('De 4 a 10 salários mínimos'),
        ]);

        return [$user, Sheet::query()->create(['user_id' => $user->id, 'student_id' => $student->id])];
    }
}
