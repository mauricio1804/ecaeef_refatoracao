<?php

namespace Database\Seeders;

use App\Models\Questionnaire;
use App\Models\QuestionnaireQuestion;
use App\Questionnaires\AnamneseQuestionnaire;
use Illuminate\Database\Seeder;

class AnamneseQuestionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $questionnaire = Questionnaire::query()->where('name', AnamneseQuestionnaire::NAME)->first();

        if (! $questionnaire) {
            return;
        }

        QuestionnaireQuestion::syncForQuestionnaire($questionnaire, AnamneseQuestionnaire::questions());
    }
}
