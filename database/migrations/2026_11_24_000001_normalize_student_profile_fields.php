<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Normaliza o cadastro de alunos: sexo, aposentadoria, estado civil, escolaridade e renda mensal
 * passam a ser tabelas próprias ligadas a students por chave estrangeira. Também adiciona o
 * complemento do endereço.
 *
 * Os dados já cadastrados são preservados: cada texto antigo vira o id da opção correspondente
 * (valores que não estiverem na lista padrão são incluídos na tabela de domínio).
 */
return new class extends Migration
{
    /**
     * tabela de domínio => [coluna antiga em students, nova FK, opções padrão na ordem de exibição]
     *
     * @var array<string, array{0: string, 1: string, 2: list<string>}>
     */
    private const LOOKUPS = [
        'genders' => ['gender', 'gender_id', ['Feminino', 'Masculino', 'Outro', 'Prefiro não informar']],
        'retirement_statuses' => ['is_retired', 'retirement_status_id', ['Não', 'Sim']],
        'marital_statuses' => ['marital_status', 'marital_status_id', ['Solteiro(a)', 'Casado(a)', 'Divorciado(a)', 'Viúvo(a)', 'União estável', 'Outro']],
        'education_levels' => ['education_level', 'education_level_id', [
            'Fundamental incompleto',
            'Fundamental completo',
            'Médio incompleto',
            'Médio completo',
            'Técnico',
            'Superior incompleto',
            'Superior completo',
            'Pós-graduação',
        ]],
        'income_ranges' => ['social_class', 'income_range_id', [
            'Até 1 salário mínimo',
            'De 1 a 2 salários mínimos',
            'De 2 a 4 salários mínimos',
            'De 4 a 10 salários mínimos',
            'De 10 a 20 salários mínimos',
            'Acima de 20 salários mínimos',
        ]],
    ];

    public function up(): void
    {
        foreach (self::LOOKUPS as $table => [, $foreignKey, $options]) {
            Schema::create($table, function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });

            $now = now();
            DB::table($table)->insert(array_map(
                fn (string $name, int $index) => ['name' => $name, 'sort_order' => $index + 1, 'created_at' => $now, 'updated_at' => $now],
                $options,
                array_keys($options),
            ));

            Schema::table('students', function (Blueprint $blueprint) use ($table, $foreignKey) {
                $blueprint->foreignId($foreignKey)->nullable()->constrained($table)->restrictOnDelete();
            });
        }

        $this->copyOldValuesToForeignKeys();

        Schema::table('students', function (Blueprint $table) {
            foreach (self::LOOKUPS as [, $foreignKey]) {
                $table->unsignedBigInteger($foreignKey)->nullable(false)->change();
            }

            $table->dropColumn(array_column(self::LOOKUPS, 0));
            $table->string('complement')->nullable()->after('number');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn('complement');
            $table->string('gender')->nullable();
            $table->boolean('is_retired')->nullable();
            $table->string('marital_status')->nullable();
            $table->string('education_level')->nullable();
            $table->string('social_class')->nullable();
        });

        foreach (self::LOOKUPS as $table => [$oldColumn, $foreignKey]) {
            $names = DB::table($table)->pluck('name', 'id');

            DB::table('students')->select(['id', $foreignKey])->orderBy('id')->each(function ($student) use ($names, $oldColumn, $foreignKey) {
                $name = $names[$student->{$foreignKey}] ?? null;
                $value = $oldColumn === 'is_retired' ? (int) ($name === 'Sim') : $name;

                DB::table('students')->where('id', $student->id)->update([$oldColumn => $value]);
            });

            Schema::table('students', function (Blueprint $blueprint) use ($foreignKey) {
                $blueprint->dropConstrainedForeignId($foreignKey);
            });

            Schema::drop($table);
        }
    }

    private function copyOldValuesToForeignKeys(): void
    {
        foreach (self::LOOKUPS as $table => [$oldColumn, $foreignKey]) {
            $ids = DB::table($table)->pluck('id', 'name');

            DB::table('students')->select(['id', $oldColumn])->orderBy('id')->each(function ($student) use ($table, $ids, $oldColumn, $foreignKey) {
                $name = $oldColumn === 'is_retired'
                    ? ($student->is_retired ? 'Sim' : 'Não')
                    : trim((string) $student->{$oldColumn});

                if ($name === '') {
                    $name = 'Não informado';
                }

                if (! isset($ids[$name])) {
                    $ids[$name] = DB::table($table)->insertGetId([
                        'name' => $name,
                        'sort_order' => (int) DB::table($table)->max('sort_order') + 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('students')->where('id', $student->id)->update([$foreignKey => $ids[$name]]);
            });
        }
    }
};
