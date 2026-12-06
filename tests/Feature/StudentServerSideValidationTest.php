<?php

namespace Tests\Feature;

use App\Models\EducationLevel;
use App\Models\Gender;
use App\Models\IncomeRange;
use App\Models\MaritalStatus;
use App\Models\RetirementStatus;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Garante que o servidor rejeita dados que só a tela (máscaras, selects, maxlength, required)
 * impediria: quem edita o HTML pelo "Inspecionar" ou envia a requisição direto não passa.
 */
class StudentServerSideValidationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function tamperedPayloads(): array
    {
        $longText = str_repeat('a', 256);

        return [
            'nome com HTML' => [['name' => '<script>alert(1)</script>'], 'name'],
            'nome como array' => [['name' => ['Maria']], 'name'],
            'CPF como array' => [['document_number' => ['52998224725']], 'document_number'],
            'e-mail como array' => [['email' => ['maria@example.com']], 'email'],
            'telefone como array' => [['phone' => ['11987654321']], 'phone'],
            'ocupação como array' => [['occupation' => ['Professora']], 'occupation'],
            'nome longo demais' => [['name' => $longText], 'name'],
            'CPF inválido' => [['document_number' => '123.456.789-00'], 'document_number'],
            'CPF com letras' => [['document_number' => 'abc'], 'document_number'],
            'e-mail inválido' => [['email' => 'maria@'], 'email'],
            'e-mail com HTML' => [['email' => 'maria@example.com<script>'], 'email'],
            'telefone com letras' => [['phone' => '11987654321abc'], 'phone'],
            'telefone com HTML' => [['phone' => '(11) 98765-4321<script>alert(1)</script>'], 'phone'],
            'telefone com texto e dígitos válidos' => [['phone' => 'tel 11987654321'], 'phone'],
            'telefone curto' => [['phone' => '(11) 9876'], 'phone'],
            'nascimento no futuro' => [['date_birth' => '01/01/2999'], 'date_birth'],
            'nascimento em formato errado' => [['date_birth' => '1958-03-15'], 'date_birth'],
            'ocupação com HTML' => [['occupation' => '<script>alert(1)</script>'], 'occupation'],
            'ocupação longa demais' => [['occupation' => $longText], 'occupation'],
            'sexo inexistente' => [['gender_id' => 999999], 'gender_id'],
            'sexo como texto' => [['gender_id' => 'Feminino'], 'gender_id'],
            'aposentado inexistente' => [['retirement_status_id' => 999999], 'retirement_status_id'],
            'estado civil inexistente' => [['marital_status_id' => 999999], 'marital_status_id'],
            'escolaridade inexistente' => [['education_level_id' => 999999], 'education_level_id'],
            'renda inexistente' => [['income_range_id' => 999999], 'income_range_id'],
            'sexo vazio' => [['gender_id' => ''], 'gender_id'],
            'rua com HTML' => [['street' => '<b>Rua</b>'], 'street'],
            'rua longa demais' => [['street' => $longText], 'street'],
            'número com letras' => [['number' => '12abc'], 'number'],
            'número negativo' => [['number' => '-5'], 'number'],
            'complemento com HTML' => [['complement' => '<img src=x onerror=alert(1)>'], 'complement'],
            'complemento longo demais' => [['complement' => $longText], 'complement'],
            'complemento com quebra de linha' => [['complement' => "Apto 1\nlinha extra"], 'complement'],
            'bairro com HTML' => [['neighborhood' => '<script>x</script>'], 'neighborhood'],
            'cidade com números' => [['city' => 'Cidade 123'], 'city'],
            'CEP inválido' => [['zip_code' => '1234'], 'zip_code'],
            'nome do contato com HTML' => [['emergency_contact_name' => '<b>João</b>', 'emergency_contact_phone' => '(11) 91234-5678'], 'emergency_contact_name'],
            'contato de emergência como array' => [['emergency_contact_name' => 'João Souza', 'emergency_contact_phone' => ['11912345678']], 'emergency_contact_phone'],
            'parentesco com HTML' => [['emergency_contact_kinship' => '<script>x</script>'], 'emergency_contact_kinship'],
            'telefone do contato com letras' => [['emergency_contact_name' => 'João Souza', 'emergency_contact_phone' => 'ligar 11912345678'], 'emergency_contact_phone'],
        ];
    }

    #[DataProvider('tamperedPayloads')]
    public function test_store_rejects_tampered_field(array $overrides, string $field): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('students.store'), $this->validData($overrides))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('students', 0);
    }

    #[DataProvider('tamperedPayloads')]
    public function test_update_rejects_tampered_field(array $overrides, string $field): void
    {
        $student = Student::query()->create([...$this->validData(), 'date_birth' => '1958-03-15', 'document_number' => '52998224725']);

        $this->actingAs(User::factory()->create())
            ->put(route('students.update', $student), $this->validData($overrides))
            ->assertSessionHasErrors($field);

        $this->assertSame('Maria Souza', $student->fresh()->name);
    }

    public function test_required_fields_cannot_be_removed_from_the_request(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('students.store'), [])
            ->assertSessionHasErrors([
                'name', 'document_number', 'email', 'phone', 'date_birth', 'occupation',
                'gender_id', 'retirement_status_id', 'marital_status_id', 'education_level_id', 'income_range_id',
            ]);
    }

    public function test_fields_outside_the_form_are_ignored(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('students.store'), $this->validData([
                'id' => 999,
                'is_active' => '0',
                'deleted_at' => '2026-01-01 00:00:00',
                'email_verified_at' => '2026-01-01 00:00:00',
                'created_at' => '2000-01-01 00:00:00',
            ]))
            ->assertSessionHasNoErrors();

        $student = Student::withTrashed()->sole();

        $this->assertNotSame(999, $student->id);
        $this->assertTrue($student->is_active);
        $this->assertNull($student->deleted_at);
        $this->assertNull($student->email_verified_at);
        $this->assertTrue($student->created_at->isToday());
    }

    public function test_valid_data_with_accents_and_common_punctuation_is_accepted(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('students.store'), $this->validData([
                'occupation' => 'Professora (aposentada), ex-diretora',
                'street' => "Rua Dr. João D'Ávila, 1º andar",
                'number' => '120',
                'complement' => 'Apto 12/B, bloco C - fundos #2',
                'neighborhood' => 'Jardim São José II',
                'emergency_contact_name' => 'João Souza',
                'emergency_contact_kinship' => 'Filho(a)',
                'emergency_contact_phone' => '(11) 3456-7890',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('students', 1);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return [
            'name' => 'Maria Souza',
            'document_number' => '529.982.247-25',
            'email' => 'maria@example.com',
            'phone' => '(11) 98765-4321',
            'date_birth' => '15/03/1958',
            'gender_id' => Gender::idFor('Feminino'),
            'occupation' => 'Professora',
            'retirement_status_id' => RetirementStatus::idFor('Sim'),
            'marital_status_id' => MaritalStatus::idFor('Casado(a)'),
            'education_level_id' => EducationLevel::idFor('Superior completo'),
            'income_range_id' => IncomeRange::idFor('De 2 a 4 salários mínimos'),
            ...$overrides,
        ];
    }
}
