<?php

namespace Database\Seeders;

use App\Models\Questionnaire;
use Illuminate\Database\Seeder;

class QuestionnaireSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $topics = [
            'Anamnese',
            'Avaliação Funcional',
            'Uso de Medicamentos Contínuos',
            'Perfil Bioquímico',
            'Exames Adicionais',
            'Quantas Consultas',
        ];

        foreach ($topics as $topic) {
            Questionnaire::query()->firstOrCreate([
                'name' => $topic,
            ]);
        }
    }
}
