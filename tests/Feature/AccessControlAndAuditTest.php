<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\DailyRecord;
use App\Models\EducationLevel;
use App\Models\Gender;
use App\Models\IncomeRange;
use App\Models\MaritalStatus;
use App\Models\RetirementStatus;
use App\Models\Sheet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AccessControlAndAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_is_disabled(): void
    {
        $this->assertFalse(Route::has('register'));

        $this->get('/register')->assertNotFound();
    }

    public function test_any_teacher_can_open_and_fill_another_teachers_sheet(): void
    {
        $owner = User::factory()->create();
        $otherTeacher = User::factory()->create();
        $sheet = $this->createSheet($owner);

        $this->actingAs($otherTeacher)->get(route('sheets.index', $sheet))->assertOk();
        $this->actingAs($otherTeacher)->get(route('medicamentosContinuos.index', $sheet))->assertOk();
        $this->actingAs($otherTeacher)
            ->post(route('dailyRecords.store', $sheet), $this->dailyRecordData())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('daily_records', 1);
        // Abrir e preencher a ficha não transfere o aluno.
        $this->assertSame($owner->id, $sheet->fresh()->user_id);
    }

    public function test_owner_and_admin_can_open_the_sheet(): void
    {
        $owner = User::factory()->create();
        $sheet = $this->createSheet($owner);

        $this->actingAs($owner)->get(route('sheets.index', $sheet))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('sheets.index', $sheet))->assertOk();
    }

    public function test_daily_record_from_another_sheet_cannot_be_edited_through_own_sheet(): void
    {
        $owner = User::factory()->create();
        $otherSheet = $this->createSheet(User::factory()->create(), 'outro@example.com', '11144477735');
        $otherRecord = DailyRecord::create(['sheet_id' => $otherSheet->id, ...$this->dailyRecordData()]);

        $this->actingAs($owner)
            ->get(route('dailyRecords.edit', [$this->createSheet($owner), $otherRecord]))
            ->assertNotFound();
    }

    public function test_opening_a_student_assigned_to_someone_else_keeps_the_responsible_teacher(): void
    {
        $owner = User::factory()->create();
        $sheet = $this->createSheet($owner);

        $this->actingAs(User::factory()->create())
            ->post(route('sheets.store'), ['student_id' => $sheet->student_id])
            ->assertRedirect(route('sheets.index', $sheet));

        $this->assertSame($owner->id, $sheet->fresh()->user_id);
        $this->assertDatabaseCount('sheets', 1);
    }

    public function test_only_admins_can_manage_teachers_and_view_audit(): void
    {
        $teacher = User::factory()->create();

        $this->actingAs($teacher)->get(route('teachers.index'))->assertForbidden();
        $this->actingAs($teacher)->get(route('admin.index'))->assertForbidden();
        $this->actingAs($teacher)->get(route('audit.index'))->assertForbidden();

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('teachers.index'))->assertOk();
        $this->actingAs($admin)->get(route('audit.index'))->assertOk();
    }

    public function test_changes_to_health_records_are_audited_with_the_author(): void
    {
        $owner = User::factory()->create();
        $sheet = $this->createSheet($owner);

        $this->actingAs($owner)
            ->post(route('dailyRecords.store', $sheet), $this->dailyRecordData())
            ->assertSessionHasNoErrors();

        $record = DailyRecord::query()->sole();

        $this->actingAs($owner)
            ->put(route('dailyRecords.update', [$sheet, $record]), [...$this->dailyRecordData(), 'pse' => 9])
            ->assertSessionHasNoErrors();

        $logs = AuditLog::query()->where('auditable_type', DailyRecord::class)->orderBy('id')->get();

        $this->assertSame(['created', 'updated'], $logs->pluck('event')->all());
        $this->assertSame($owner->id, $logs[1]->user_id);
        $this->assertSame(['pse' => 5], $logs[1]->old_values);
        $this->assertSame(['pse' => 9], $logs[1]->new_values);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('audit.index'))
            ->assertOk()
            ->assertSee('Avaliação diária #'.$record->id);
    }

    public function test_passwords_are_never_written_to_the_audit_log(): void
    {
        $user = User::factory()->create();

        $this->assertNull(
            AuditLog::query()->where('auditable_type', User::class)->where('auditable_id', $user->id)->value('new_values')['password'] ?? null,
        );
    }

    /**
     * @return array<string, int|string>
     */
    private function dailyRecordData(): array
    {
        return [
            'pse' => 5,
            'systolic_pressure' => 120,
            'diastolic_pressure' => 80,
            'max_heart_rate' => 150,
            'resting_heart_rate' => 70,
        ];
    }

    private function createSheet(User $teacher, string $email = 'aluno@example.com', string $cpf = '52998224725'): Sheet
    {
        $studentId = DB::table('students')->where('email', $email)->value('id') ?? DB::table('students')->insertGetId([
            'name' => 'Aluno '.$email,
            'document_number' => $cpf,
            'email' => $email,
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

        return Sheet::query()->firstOrCreate(['student_id' => $studentId], ['user_id' => $teacher->id]);
    }
}
