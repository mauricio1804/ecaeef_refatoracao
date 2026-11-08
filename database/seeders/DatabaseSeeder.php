<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => 'password',
                'document_number' => '00000000000',
                'phone' => '(00) 00000-0000',
                'date_birth' => '2000-01-01',
                'role' => User::ROLE_ADMIN,
            ]
        );

        $this->call(QuestionnaireSeeder::class);
        $this->call(AnamneseQuestionsSeeder::class);
        $this->call(AvaliacaoFuncionalQuestionsSeeder::class);
        $this->call(PerfilBioquimicoQuestionsSeeder::class);
    }
}
