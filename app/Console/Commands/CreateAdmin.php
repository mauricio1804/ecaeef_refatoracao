<?php

namespace App\Console\Commands;

use App\Concerns\TeacherValidationRules;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Creates an administrator account from the terminal. Meant for the first access on a new server,
 * where there is no admin yet to register people through Configurações → Professores.
 */
class CreateAdmin extends Command
{
    use TeacherValidationRules;

    protected $signature = 'caeef:criar-admin';

    protected $description = 'Cria uma conta de administrador (use no primeiro acesso de um servidor novo)';

    public function handle(): int
    {
        $input = [
            'name' => text('Nome completo', required: true),
            'email' => mb_strtolower(trim(text('E-mail', required: true))),
            'document_number' => text('CPF', required: true),
            'phone' => text('Telefone (com DDD)', required: true),
            'date_birth' => text('Data de nascimento (dd/mm/aaaa)', required: true),
            'password' => password('Senha', required: true),
            'password_confirmation' => password('Confirme a senha', required: true),
        ];

        $input = $this->normalizeTeacherInput($input);

        $validator = Validator::make($input, $this->teacherRules(), $this->teacherMessages());

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            $this->error('Nenhuma conta foi criada. Rode o comando de novo.');

            return self::FAILURE;
        }

        $validated = $validator->validated();
        $validated['date_birth'] = Carbon::createFromFormat('d/m/Y', $validated['date_birth'])->format('Y-m-d');

        $user = User::create([
            ...$validated,
            'role' => User::ROLE_ADMIN,
        ]);

        $this->info("Administrador {$user->name} ({$user->email}) criado com sucesso.");

        return self::SUCCESS;
    }
}
