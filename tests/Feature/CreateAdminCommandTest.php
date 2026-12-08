<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    private function answers(array $overrides = []): array
    {
        return [
            'Nome completo' => 'Maria da Silva',
            'E-mail' => 'Maria@Clinica.com',
            'CPF' => '529.982.247-25',
            'Telefone (com DDD)' => '(42) 99999-8888',
            'Data de nascimento (dd/mm/aaaa)' => '10/05/1985',
            'Senha' => 'Senha-Forte-2026!',
            'Confirme a senha' => 'Senha-Forte-2026!',
            ...$overrides,
        ];
    }

    private function runCommand(array $answers)
    {
        $command = $this->artisan('caeef:criar-admin');

        foreach ($answers as $question => $answer) {
            $command->expectsQuestion($question, $answer);
        }

        return $command;
    }

    public function test_command_creates_an_administrator(): void
    {
        $this->runCommand($this->answers())->assertSuccessful();

        $user = User::query()->where('email', 'maria@clinica.com')->firstOrFail();

        $this->assertTrue($user->isAdmin());
        $this->assertTrue($user->isActive());
        $this->assertSame('52998224725', $user->document_number);
        $this->assertSame('1985-05-10', $user->date_birth->format('Y-m-d'));
        $this->assertTrue(Hash::check('Senha-Forte-2026!', $user->password));
    }

    public function test_command_refuses_invalid_data_and_creates_nothing(): void
    {
        $this->runCommand($this->answers([
            'CPF' => '111.111.111-11',
            'Confirme a senha' => 'outra-senha',
        ]))->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    public function test_command_refuses_an_email_already_in_use(): void
    {
        User::factory()->create(['email' => 'maria@clinica.com']);

        $this->runCommand($this->answers())->assertFailed();

        $this->assertSame(1, User::query()->count());
    }

    public function test_seeder_does_not_create_the_test_admin_outside_development(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])->assertSuccessful();

        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
        $this->assertDatabaseHas('questionnaires', ['name' => 'Anamnese']);
    }

    public function test_seeder_creates_the_test_admin_in_development(): void
    {
        $this->app['env'] = 'local';

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'role' => User::ROLE_ADMIN]);
    }
}
