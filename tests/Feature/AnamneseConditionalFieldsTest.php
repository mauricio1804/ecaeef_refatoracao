<?php

namespace Tests\Feature;

use App\Models\EducationLevel;
use App\Models\Gender;
use App\Models\IncomeRange;
use App\Models\MaritalStatus;
use App\Models\Questionnaire;
use App\Models\QuestionnaireResponse;
use App\Models\RetirementStatus;
use App\Models\Sheet;
use App\Models\User;
use Database\Seeders\AnamneseQuestionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AnamneseConditionalFieldsTest extends TestCase
{
    use RefreshDatabase;

    public function test_form_marks_follow_up_questions_with_their_parent_question(): void
    {
        [$user, $sheet, $questionnaire] = $this->setUpAnamnese();

        $this->actingAs($user)
            ->get(route('assessments.show', [$sheet, $questionnaire]))
            ->assertOk()
            ->assertSee('data-depends-on="caiu12Meses"', false)
            ->assertSee('data-depends-on="jaTentouResolverAntes"', false);
    }

    public function test_follow_up_questions_are_not_required_when_answer_is_no(): void
    {
        [$user, $sheet, $questionnaire] = $this->setUpAnamnese();

        $this->actingAs($user)
            ->post(route('assessments.store', [$sheet, $questionnaire]), $this->baseAnswers([
                'caiu12Meses' => '0',
                'jaTentouResolverAntes' => '0',
                'jaDesistiu' => '0',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('assessments.show', [$sheet, $questionnaire]));
    }

    public function test_follow_up_questions_are_required_when_answer_is_yes(): void
    {
        [$user, $sheet, $questionnaire] = $this->setUpAnamnese();

        $this->actingAs($user)
            ->post(route('assessments.store', [$sheet, $questionnaire]), $this->baseAnswers([
                'caiu12Meses' => '1',
                'jaTentouResolverAntes' => '1',
                'jaDesistiu' => '1',
            ]))
            ->assertSessionHasErrors([
                'quantasQuedas',
                'dataQueda',
                'razaoQueda',
                'localQueda',
                'quantasVezes',
                'motivoDesistencia',
            ]);
    }

    public function test_follow_up_answers_are_discarded_when_answer_is_no(): void
    {
        [$user, $sheet, $questionnaire] = $this->setUpAnamnese();

        $this->actingAs($user)
            ->post(route('assessments.store', [$sheet, $questionnaire]), $this->baseAnswers([
                'caiu12Meses' => '1',
                'quantasQuedas' => '3',
                'dataQueda' => now()->subMonth()->format('d/m/Y'),
                'razaoQueda' => 'Local Molhado',
                'localQueda' => 'Em casa',
                'jaTentouResolverAntes' => '0',
                'quantasVezes' => '5',
                'jaDesistiu' => '0',
                'motivoDesistencia' => 'Texto que não deve ser salvo',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('3', $this->responseFor($sheet, $questionnaire, 'Se sim, quantas vezes'));
        $this->assertSame('', $this->responseFor($sheet, $questionnaire, 'Se sim, quantas vezes tentou resolver'));
        $this->assertSame('', $this->responseFor($sheet, $questionnaire, 'Se sim, qual o motivo da desistência'));
    }

    /**
     * @return array{0: User, 1: Sheet, 2: Questionnaire}
     */
    public function test_smoking_follow_ups_depend_on_their_own_question(): void
    {
        [$user, $sheet, $questionnaire] = $this->setUpAnamnese();

        $this->actingAs($user)
            ->get(route('assessments.show', [$sheet, $questionnaire]))
            ->assertOk()
            ->assertSee('Se sim, há quanto tempo fuma? (anos)')
            ->assertSeeInOrder(['data-depends-on="fumaCigarro"', 'fumaCigarroHaQuantoTempo'], false)
            ->assertSeeInOrder(['data-depends-on="jaFumou"', 'jaFumouQuantidadeAnos'], false)
            ->assertSeeInOrder(['data-depends-on="jaFumou"', 'jaFumouParouAQuantoTempoAnos'], false);

        $this->actingAs($user)
            ->post(route('assessments.store', [$sheet, $questionnaire]), $this->baseAnswers([
                'fumaCigarro' => '1',
                'fumaCigarroHaQuantoTempo' => '12',
                'caiu12Meses' => '0',
                'jaTentouResolverAntes' => '0',
                'jaDesistiu' => '0',
                'jaFumou' => '0',
                'jaFumouQuantidadeAnos' => '5',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('12', $this->responseFor($sheet, $questionnaire, 'Se sim, há quanto tempo fuma? (anos)'));
        $this->assertSame('', $this->responseFor($sheet, $questionnaire, 'Se sim, por quantos anos'));
    }

    private function setUpAnamnese(): array
    {
        $user = User::factory()->create();
        $questionnaire = Questionnaire::query()->create(['name' => 'Anamnese']);
        $this->seed(AnamneseQuestionsSeeder::class);

        $studentId = DB::table('students')->insertGetId([
            'name' => 'Estudante da anamnese',
            'document_number' => '52998224725',
            'email' => 'anamnese@example.com',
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

        $sheet = Sheet::query()->create(['user_id' => $user->id, 'student_id' => $studentId]);

        return [$user, $sheet, $questionnaire];
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function baseAnswers(array $overrides): array
    {
        return [
            'saudeGeral' => 'Boa',
            'encaminhamento' => 'CEFISIO',
            'motivoEncaminhamento' => 'Fortalecimento',
            'fumaCigarro' => '0',
            'jaFumou' => '0',
            'descricaoProblemaSaude' => 'Nenhum',
            'objetivosAoProcurarAClinica' => 'Melhorar o condicionamento',
            'esforcosTarefaCasa' => '3',
            'esforcoAndarForaDeCasa' => '3',
            'esforcoLazer' => '3',
            'esforcoTrabalho' => '3',
            'exercicioFisicoRegular' => 'Caminhada',
            'quantasVezesSemana' => '2x por semana',
            'esforcoParaEsseExercicio' => '4',
            ...$overrides,
        ];
    }

    private function responseFor(Sheet $sheet, Questionnaire $questionnaire, string $question): ?string
    {
        return QuestionnaireResponse::query()
            ->where('sheet_id', $sheet->id)
            ->whereHas('question', fn ($query) => $query
                ->where('questionnaire_id', $questionnaire->id)
                ->where('question', $question))
            ->value('response');
    }
}
