<?php

namespace Database\Seeders;

use App\Models\Questionnaire;
use App\Models\QuestionnaireQuestion;
use App\Questionnaires\AvaliacaoFuncionalQuestionnaire;
use Illuminate\Database\Seeder;

class AvaliacaoFuncionalQuestionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $questionnaire = Questionnaire::query()->where('name', AvaliacaoFuncionalQuestionnaire::NAME)->first();

        if (! $questionnaire) {
            return;
        }

        QuestionnaireQuestion::syncForQuestionnaire($questionnaire, AvaliacaoFuncionalQuestionnaire::questions());
    }
}
