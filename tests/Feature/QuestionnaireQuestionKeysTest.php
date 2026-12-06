<?php

namespace Tests\Feature;

use App\Models\EducationLevel;
use App\Models\Gender;
use App\Models\IncomeRange;
use App\Models\MaritalStatus;
use App\Models\Questionnaire;
use App\Models\QuestionnaireQuestion;
use App\Models\QuestionnaireResponse;
use App\Models\RetirementStatus;
use App\Models\Sheet;
use App\Models\User;
use App\Questionnaires\AnamneseQuestionnaire;
use App\Questionnaires\AvaliacaoFuncionalQuestionnaire;
use App\Questionnaires\PerfilBioquimicoQuestionnaire;
use Database\Seeders\AnamneseQuestionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QuestionnaireQuestionKeysTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_question_has_a_unique_key_and_text(): void
    {
        foreach ([AnamneseQuestionnaire::class, AvaliacaoFuncionalQuestionnaire::class, PerfilBioquimicoQuestionnaire::class] as $definition) {
            $fields = $definition::fields();
            $questions = $definition::questions();

            $this->assertCount(count($fields), $questions, "{$definition} tem chaves repetidas.");
            $this->assertCount(count($questions), array_unique($questions), "{$definition} tem textos repetidos.");
        }
    }

    public function test_legacy_questions_receive_their_key_and_keep_their_answers(): void
    {
        $questionnaire = Questionnaire::query()->create(['name' => AnamneseQuestionnaire::NAME]);
        $legacyQuestion = QuestionnaireQuestion::query()->create([
            'questionnaire_id' => $questionnaire->id,
            'question' => 'Se sim, quantas vezes',
        ]);
        $sheet = $this->createSheet();
        QuestionnaireResponse::query()->create([
            'sheet_id' => $sheet->id,
            'question_id' => $legacyQuestion->id,
            'response' => '2',
        ]);

        $this->seed(AnamneseQuestionsSeeder::class);

        $this->assertSame('quantasQuedas', $legacyQuestion->fresh()->key);
        $this->assertSame(
            count(AnamneseQuestionnaire::questions()),
            QuestionnaireQuestion::query()->where('questionnaire_id', $questionnaire->id)->count(),
        );
        $this->assertSame(
            '2',
            QuestionnaireResponse::query()->where('question_id', $legacyQuestion->id)->value('response'),
        );
    }

    public function test_answers_survive_a_change_in_the_question_text(): void
    {
        $questionnaire = Questionnaire::query()->create(['name' => AnamneseQuestionnaire::NAME]);
        $this->seed(AnamneseQuestionsSeeder::class);

        $question = QuestionnaireQuestion::query()->where('key', 'saudeGeral')->sole();
        $question->update(['question' => 'Como você considera a sua saúde?']);

        $sheet = $this->createSheet();
        QuestionnaireResponse::query()->create([
            'sheet_id' => $sheet->id,
            'question_id' => $question->id,
            'response' => 'Boa',
        ]);

        $this->actingAs($sheet->user)
            ->get(route('assessments.show', [$sheet, $questionnaire]))
            ->assertOk()
            ->assertSee('<option value="Boa" selected', false);
    }

    public function test_new_sheet_shows_creation_message(): void
    {
        $user = User::factory()->create();
        $studentId = $this->createStudentId();

        $this->actingAs($user)
            ->post(route('sheets.store'), ['student_id' => $studentId])
            ->assertSessionHas('status', 'Ficha criada com sucesso.');

        $this->actingAs($user)
            ->post(route('sheets.store'), ['student_id' => $studentId])
            ->assertSessionMissing('status');
    }

    private function createSheet(): Sheet
    {
        return Sheet::query()->create([
            'user_id' => User::factory()->create()->id,
            'student_id' => $this->createStudentId(),
        ]);
    }

    private function createStudentId(): int
    {
        return DB::table('students')->insertGetId([
            'name' => 'Aluno das perguntas',
            'document_number' => '52998224725',
            'email' => 'perguntas@example.com',
            'phone' => '11987654321',
            'date_birth' => '1960-01-01',
            'gender_id' => Gender::idFor('Outro'),
            'occupation' => 'Aposentado',
            'retirement_status_id' => RetirementStatus::idFor('Sim'),
            'marital_status_id' => MaritalStatus::idFor('Casado(a)'),
            'education_level_id' => EducationLevel::idFor('Superior completo'),
            'income_range_id' => IncomeRange::idFor('De 4 a 10 salários mínimos'),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
