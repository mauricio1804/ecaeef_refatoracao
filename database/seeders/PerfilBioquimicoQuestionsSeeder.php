<?php

namespace Database\Seeders;

use App\Models\Questionnaire;
use App\Models\QuestionnaireQuestion;
use App\Questionnaires\PerfilBioquimicoQuestionnaire;
use Illuminate\Database\Seeder;

class PerfilBioquimicoQuestionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $questionnaire = Questionnaire::query()->where('name', PerfilBioquimicoQuestionnaire::NAME)->first();

        if (! $questionnaire) {
            return;
        }

        QuestionnaireQuestion::syncForQuestionnaire($questionnaire, PerfilBioquimicoQuestionnaire::questions());
    }
}
