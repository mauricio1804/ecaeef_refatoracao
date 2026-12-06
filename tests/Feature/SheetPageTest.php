<?php

namespace Tests\Feature;

use App\Models\DailyRecord;
use App\Models\EducationLevel;
use App\Models\Exercise;
use App\Models\Gender;
use App\Models\IncomeRange;
use App\Models\MaritalStatus;
use App\Models\RetirementStatus;
use App\Models\Sheet;
use App\Models\TrainingProgram;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SheetPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_sheet_shows_add_buttons_and_daily_records_tab_by_default(): void
    {
        [$user, $sheet] = $this->createSheetWithData();

        $this->actingAs($user)
            ->get(route('sheets.index', $sheet))
            ->assertOk()
            ->assertSee(route('dailyRecords.create', $sheet), false)
            ->assertSee(route('treinamentos.create', $sheet), false)
            ->assertSee('Avaliação de')
            ->assertDontSee('Supino reto');
    }

    public function test_sheet_trainings_tab_lists_created_trainings(): void
    {
        [$user, $sheet] = $this->createSheetWithData();

        $this->actingAs($user)
            ->get(route('sheets.index', ['sheet' => $sheet, 'tab' => 'trainings']))
            ->assertOk()
            ->assertSee('Supino reto')
            ->assertDontSee('Avaliação de');
    }

    public function test_sheet_rejects_unknown_tab(): void
    {
        [$user, $sheet] = $this->createSheetWithData();

        $this->actingAs($user)
            ->get(route('sheets.index', ['sheet' => $sheet, 'tab' => 'invalida']))
            ->assertSessionHasErrors('tab');
    }

    /**
     * @return array{0: User, 1: Sheet}
     */
    private function createSheetWithData(): array
    {
        $user = User::factory()->create();

        $studentId = DB::table('students')->insertGetId([
            'name' => 'Estudante da ficha',
            'document_number' => '52998224725',
            'email' => 'ficha@example.com',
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

        DailyRecord::create([
            'sheet_id' => $sheet->id,
            'pse' => 5,
            'systolic_pressure' => 120,
            'diastolic_pressure' => 80,
            'max_heart_rate' => 150,
            'resting_heart_rate' => 70,
        ]);

        $trainingProgram = TrainingProgram::query()->create([
            'sheet_id' => $sheet->id,
            'started_at' => now(),
            'ended_at' => now()->addMonth(),
        ]);

        $trainingProgram->trainingProgramExercises()->create([
            'exercise_id' => Exercise::query()->create(['name' => 'Supino reto'])->id,
            'series' => 3,
            'intensity' => 10,
            'repetition_number' => 12,
            'time_interval' => 60,
        ]);

        return [$user, $sheet];
    }
}
