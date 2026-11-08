# Banco de dados: guia para desenvolvedores

Este documento explica **como o banco de dados do sistema da Clínica Escola de Educação Física (CAEEF) está organizado**, por que ele foi modelado assim e como trabalhar com ele no código. Leia antes de criar migrations, mexer em questionários ou escrever relatórios.

> O diagrama completo das tabelas está em [`Diagrama de classes.png`](<../Diagrama de classes.png>), na raiz do projeto. Este guia segue a mesma divisão, mas explica o *porquê* de cada parte.

---

## Sumário

1. [Visão geral](#1-visão-geral)
2. [O conceito central: a Ficha](#2-o-conceito-central-a-ficha)
3. [Mapa dos módulos](#3-mapa-dos-módulos)
4. [Tabelas por módulo](#4-tabelas-por-módulo)
   - [4.1 Usuários e acesso](#41-usuários-e-acesso)
   - [4.2 Alunos](#42-alunos)
   - [4.3 Fichas](#43-fichas)
   - [4.4 Acompanhamento: avaliações diárias e treinamentos](#44-acompanhamento-avaliações-diárias-e-treinamentos)
   - [4.5 Questionários (Anamnese, Avaliação Funcional, Perfil Bioquímico)](#45-questionários-anamnese-avaliação-funcional-perfil-bioquímico)
   - [4.6 Registros clínicos](#46-registros-clínicos)
   - [4.7 Agenda de atendimentos](#47-agenda-de-atendimentos)
   - [4.8 Lista de espera](#48-lista-de-espera)
   - [4.9 Estoque de equipamentos](#49-estoque-de-equipamentos)
   - [4.10 Auditoria](#410-auditoria)
   - [4.11 Tabelas do framework](#411-tabelas-do-framework)
5. [Convenções do projeto](#5-convenções-do-projeto)
6. [Receitas: como fazer as tarefas mais comuns](#6-receitas-como-fazer-as-tarefas-mais-comuns)
7. [Pontos de atenção e dívidas técnicas](#7-pontos-de-atenção-e-dívidas-técnicas)

---

## 1. Visão geral

| Item | Valor |
|---|---|
| Framework | Laravel 13 (Eloquent ORM) |
| Banco em uso | MySQL, no container `mysql` (veja `.env`) |
| Banco dos testes | SQLite em memória (`DB_CONNECTION=sqlite DB_DATABASE=:memory:`) |
| Migrations | `database/migrations/` e `database/migrations/Estoque/` |
| Models | `app/Models/` e `app/Models/Estoque/` |
| Seeders | `database/seeders/` |

**As migrations do Estoque ficam numa subpasta.** O Laravel só lê `database/migrations/` por padrão. A subpasta `Estoque/` é registrada manualmente em `AppServiceProvider::boot()`:

```php
$this->loadMigrationsFrom(database_path('migrations/Estoque'));
```

Se você criar outra subpasta de migrations, registre-a do mesmo jeito.

**Comandos do dia a dia** (rode dentro do container se estiver usando Docker/Sail):

```bash
php artisan migrate              # aplica migrations pendentes
php artisan migrate:status       # mostra o que já rodou
php artisan db:seed              # cria questionários, perguntas e o usuário administrador inicial
php artisan migrate:fresh --seed # APAGA TUDO e recria (apenas em desenvolvimento!)
```

---

## 2. O conceito central: a Ficha

Quase todo dado clínico do sistema pertence a uma **ficha** (`sheets`), não diretamente ao aluno.

```
Aluno (students) ──1:1──> Ficha (sheets) <──N:1── Professor responsável (users)
                              │
                              ├── avaliações diárias       (daily_records)
                              ├── treinamentos             (training_programs)
                              ├── respostas de questionário (questionnaire_responses)
                              ├── medicamentos contínuos   (medicamentos_continuos)
                              ├── consultas médicas        (consultas_medicas)
                              ├── exames adicionais        (exames_adicionais)
                              └── atendimentos agendados   (appointments)
```

**Por que existe a ficha?** Ela liga **um aluno** a **um professor responsável**. É por ela que o sistema decide quem pode ver os dados de saúde: a `SheetPolicy` (`app/Policies/SheetPolicy.php`) só libera o professor dono da ficha ou um administrador. Todas as rotas `/sheets/{sheet}/...` passam por essa verificação (`routes/web.php`, grupo `can:view,sheet`).

**Regras importantes:**

- Na prática, cada aluno tem **uma única ficha**. A ficha é criada pelo botão "Ficha" da lista de alunos (`SheetController::store`, com `firstOrCreate` por `student_id`).
- **Trocar o professor de um aluno não cria outra ficha:** o administrador altera o `user_id` da ficha existente (Configurações > Admin). O histórico clínico continua junto.
- ⚠️ A unicidade "um aluno, uma ficha" é garantida **só pelo código**. Não existe índice `unique` em `sheets.student_id` (veja a [seção 7](#7-pontos-de-atenção-e-dívidas-técnicas)).

---

## 3. Mapa dos módulos

Diagrama simplificado das relações. O GitHub e o VS Code com extensão de Mermaid desenham este bloco; as colunas completas estão no diagrama PNG.

```mermaid
erDiagram
    users ||--o{ sheets : "é responsável por"
    students ||--o| sheets : "tem"
    sheets ||--o{ daily_records : ""
    sheets ||--o{ training_programs : ""
    training_programs ||--o{ training_programs_exercises : ""
    exercises ||--o{ training_programs_exercises : ""
    sheets ||--o{ questionnaire_responses : ""
    questionnaires ||--o{ questionnaire_questions : ""
    questionnaire_questions ||--o{ questionnaire_responses : ""
    sheets ||--o{ medicamentos_continuos : ""
    sheets ||--o{ consultas_medicas : ""
    sheets ||--o{ exames_adicionais : ""
    sheets ||--o{ appointments : ""
    appointments ||--o{ appointment_occurrences : ""
    users ||--o{ audit_logs : "fez"
    loanees ||--o{ equipment_loans : ""
    users ||--o{ equipment_loans : "registrou"
    equipment_loans ||--o{ equipment_loan_items : ""
    equipments ||--o{ equipment_loan_items : ""
    classes ||--o{ class_equipment_allocations : ""
    equipments ||--o{ class_equipment_allocations : ""
```

| Módulo | Tabelas | Depende da ficha? |
|---|---|---|
| Usuários e acesso | `users`, `password_reset_tokens`, `sessions` | Não |
| Alunos | `students` | Não |
| Ficha | `sheets` | É a própria |
| Acompanhamento | `daily_records`, `training_programs`, `training_programs_exercises`, `exercises` | Sim |
| Questionários | `questionnaires`, `questionnaire_questions`, `questionnaire_responses` | Respostas, sim |
| Registros clínicos | `medicamentos_continuos`, `consultas_medicas`, `exames_adicionais` | Sim |
| Agenda | `appointments`, `appointment_occurrences` | Sim |
| Lista de espera | `waiting_lists` | Não (pessoas que ainda não são alunos) |
| Estoque | `equipments`, `equipment_loans`, `equipment_loan_items`, `loanees`, `classes`, `class_equipment_allocations` | Não |
| Auditoria | `audit_logs` | Não (registra alterações de todas) |
| Framework | `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations` | Não |

---

## 4. Tabelas por módulo

Nas tabelas abaixo, **FK** indica chave estrangeira e **null** indica que a coluna aceita valor vazio.

### 4.1 Usuários e acesso

#### `users`: professores e administradores
Model: `App\Models\User`

| Coluna | Tipo | Observação |
|---|---|---|
| `id` | bigint | PK |
| `name`, `email` | string | `email` é único |
| `password` | string | Sempre com hash (cast `hashed`). Nunca grave senha em texto puro. |
| `document_number` | string | CPF, único. Validado com `App\Rules\ValidCpf`. |
| `phone` | string | Validado com `App\Rules\ValidBrazilianPhone` |
| `date_birth` | date | |
| `role` | string(20) | `teacher` (padrão) ou `admin`. Constantes `User::ROLE_TEACHER` e `User::ROLE_ADMIN`. |
| `two_factor_*` | text/timestamp, null | Usadas pelo Fortify quando o 2FA está ligado |
| `email_verified_at`, `remember_token` | | Padrão do Laravel |
| `deleted_at` | timestamp, null | ⚠️ Existe, mas o model **não** usa soft delete |

**Papéis:**
- `admin` vê todas as fichas e acessa Configurações > Professores, Admin e Auditoria, além da exportação de todos os alunos. A checagem no código é `$user->isAdmin()`, ou o gate `can:admin` nas rotas.
- `teacher` vê apenas as fichas em que `sheets.user_id` é o próprio `id`.
- A migration `2026_10_27_000001_add_role_to_users_table` promoveu a **conta mais antiga** a administrador, para o sistema nunca ficar sem admin.
- O cadastro público está **desligado** (`config/fortify.php`). Contas novas são criadas por um admin em Configurações > Professores.

`password_reset_tokens` e `sessions` são tabelas padrão do Laravel; o código da aplicação não mexe nelas.

### 4.2 Alunos

#### `students`
Model: `App\Models\Student` (usa `SoftDeletes`)

| Grupo | Colunas | Observação |
|---|---|---|
| Identificação | `name`, `document_number` (CPF, único), `email` (único), `phone`, `date_birth` | Obrigatórios |
| Perfil | `gender`, `occupation`, `is_retired`, `marital_status`, `education_level`, `social_class` | Obrigatórios |
| Situação | `is_active` (boolean, padrão `true`), `deleted_at` | Veja "Desativação" abaixo |
| Endereço | `street`, `number`, `neighborhood`, `city`, `zip_code` | Opcionais. O CEP preenche o endereço pela API ViaCEP, no navegador. |
| Emergência | `emergency_contact_name`, `emergency_contact_kinship`, `emergency_contact_phone` | Opcionais |
| Não usado | `email_verified_at` | Herança do modelo de usuário, sem uso |

**Listas fechadas.** As colunas abaixo são `string` no banco, mas só aceitam os valores definidos em constantes no model. As constantes alimentam tanto a validação (`StudentRequest`) quanto os `<select>` da tela:

| Coluna | Constante | Valores |
|---|---|---|
| `gender` | `Student::GENDERS` | Feminino, Masculino, Outro, Prefiro não informar |
| `marital_status` | `Student::MARITAL_STATUSES` | Solteiro(a), Casado(a), Divorciado(a), Viúvo(a), União estável |
| `education_level` | `Student::EDUCATION_LEVELS` | Fundamental, Médio, Técnico, Superior, Pós-graduação |
| `social_class` | `Student::SOCIAL_CLASSES` | A, B, C, D, E |

Para incluir uma opção nova, **altere só a constante**. Não precisa de migration.

**Desativação.** O botão "Desativar" da lista grava `is_active = false` **e** faz soft delete (`deleted_at`). O aluno some das listagens, mas os dados continuam no banco. Para ver os desativados, use `Student::onlyTrashed()`; para restaurar, `$student->restore()` e `is_active = true`.

### 4.3 Fichas

#### `sheets`
Model: `App\Models\Sheet`

| Coluna | Tipo | Observação |
|---|---|---|
| `id` | bigint | PK |
| `student_id` | FK → `students.id` | Sem `cascade` |
| `user_id` | FK → `users.id` | Professor responsável. Sem `cascade`. |
| `deleted_at` | timestamp, null | ⚠️ Existe, mas o model **não** usa soft delete |

Relações disponíveis no model: `student`, `user`, `dailyRecords`, `trainingPrograms`, `questionnaireResponses`, `medicamentosContinuos`, `consultasMedicas`, `examesAdicionais` e `appointments`.

### 4.4 Acompanhamento: avaliações diárias e treinamentos

#### `daily_records`: avaliação diária
Indicadores coletados antes ou depois de cada atendimento. Model: `App\Models\DailyRecord`

| Coluna | Tipo | Faixa aceita pela validação (`DailyRecordRequest`) |
|---|---|---|
| `sheet_id` | FK → `sheets` | |
| `pse` | int | 0 a 20 (Percepção Subjetiva de Esforço) |
| `systolic_pressure` | int | 40 a 300 mmHg |
| `diastolic_pressure` | int | 20 a 200 mmHg |
| `max_heart_rate` | int | 30 a 250 bpm |
| `resting_heart_rate` | int | 30 a 220 bpm |
| `comment` | string(255), null | |

A exclusão é **definitiva**: o model não usa soft delete, apesar da coluna `deleted_at`.

#### `training_programs`, `training_programs_exercises` e `exercises`: treinamentos

```
training_programs (1) ──< training_programs_exercises >── (1) exercises
   período e comentário       séries, intensidade,           catálogo de nomes
                              repetições, intervalo           (ex.: "Supino reto")
```

- **`training_programs`** guarda o plano: `sheet_id`, `started_at` (gravado como 00:00:00 do dia), `ended_at` (gravado como 23:59:59 do dia) e `comment` (até 300 caracteres).
- **`exercises`** é um **catálogo compartilhado** de nomes de exercício. Quando o professor digita um nome novo, o sistema cria o registro com `Exercise::firstOrCreate(['name' => ...])`. O mesmo exercício é reaproveitado por todos os treinamentos.
- **`training_programs_exercises`** é a tabela intermediária, com os parâmetros de cada exercício no plano: `series`, `intensity`, `repetition_number` e `time_interval` (em segundos).
- **Ao salvar um treinamento**, as linhas de exercícios do plano são apagadas e recriadas (`TreinamentoController::persistTrainingProgram`). Por isso os IDs dessas linhas mudam a cada edição. Não guarde referências a elas.

Todas as três tabelas usam soft delete.

### 4.5 Questionários (Anamnese, Avaliação Funcional, Perfil Bioquímico)

Esta é a parte que mais costuma confundir quem chega ao projeto. As respostas **não** ficam em colunas próprias (por exemplo, uma tabela `anamneses` com uma coluna `fuma`). Elas seguem o modelo **pergunta e resposta**:

```
questionnaires              questionnaire_questions                 questionnaire_responses
┌────┬──────────┐          ┌────┬──────────────────┬────────────┐   ┌──────────┬─────────────┬──────────┐
│ id │ name     │          │ id │ questionnaire_id │ key        │   │ sheet_id │ question_id │ response │
├────┼──────────┤   1:N    ├────┼──────────────────┼────────────┤   ├──────────┼─────────────┼──────────┤
│ 1  │ Anamnese │ ───────> │ 6  │ 1                │ fumaCigarro│ <─│ 12       │ 6           │ "0"      │
└────┴──────────┘          └────┴──────────────────┴────────────┘   └──────────┴─────────────┴──────────┘
```

**Por que esse modelo?** Para adicionar ou alterar uma pergunta, basta mudar o código e rodar o seeder. Não é preciso uma migration para cada pergunta nova.

#### As três tabelas

| Tabela | Colunas principais | Papel |
|---|---|---|
| `questionnaires` | `name` | A lista de questionários. Criada pelo `QuestionnaireSeeder`: Anamnese, Avaliação Funcional, Uso de Medicamentos Contínuos, Perfil Bioquímico, Exames Adicionais e Quantas Consultas. |
| `questionnaire_questions` | `questionnaire_id`, **`key`**, `question` | As perguntas. `key` é o identificador fixo; `question` é o texto exibido. Existe índice único em (`questionnaire_id`, `key`). |
| `questionnaire_responses` | `sheet_id`, `question_id`, `response` (text) | Uma linha por pergunta respondida em cada ficha |

#### A regra de ouro: sempre localize a pergunta pela `key`, nunca pelo texto

O texto da pergunta pode ser corrigido a qualquer momento (um erro de digitação, por exemplo). A `key` nunca muda. Os controllers localizam as perguntas assim:

```php
$questionsByKey = $questionnaire->questions->keyBy('key');
$question = $questionsByKey->get('fumaCigarro');
```

#### De onde vêm as perguntas: as classes de definição

Cada questionário estruturado tem uma classe em `app/Questionnaires/`, que é a **fonte única** das perguntas:

| Classe | Questionário |
|---|---|
| `AnamneseQuestionnaire` | Anamnese |
| `AvaliacaoFuncionalQuestionnaire` | Avaliação Funcional (organizada em seções) |
| `PerfilBioquimicoQuestionnaire` | Perfil Bioquímico (organizado em seções) |

Cada campo da definição tem este formato:

```php
[
    'name' => 'quantasQuedas',          // vira questionnaire_questions.key
    'depends_on' => 'caiu12Meses',      // opcional: só vale se a pergunta principal for "Sim" (1)
    'question' => 'Se sim, quantas vezes', // vira questionnaire_questions.question
    'label' => 'Se sim, quantas vezes', // texto exibido no formulário e no PDF
    'type' => 'number',                 // text, textarea, number, select, select-bool, select-number, date-text
    'required' => true,
    'rules' => ['required', 'integer', 'min:0', 'max:1000'],
]
```

A mesma definição é usada em quatro lugares: no **formulário** (view), na **validação** (`::rules()`), no **seeder** (`::questions()`) e no **PDF** (`ExportController`). Por isso, para mudar uma pergunta, você só mexe na definição.

#### Como os valores são gravados em `response`

`response` é sempre **texto**:

| Tipo do campo | Exemplo gravado |
|---|---|
| `select-bool` (Sim/Não) | `"1"` = Sim, `"0"` = Não |
| `number`, `select-number` | `"7"` |
| `date-text` | `"10/05/2026"`, no formato **dd/mm/aaaa**, como foi digitado |
| `text`, `textarea`, `select` | O próprio texto |
| Pergunta dependente quando a principal é "Não" | `""` (vazio) |

#### Os outros três "questionários"

"Uso de Medicamentos Contínuos", "Exames Adicionais" e "Quantas Consultas" aparecem na tela de Avaliações junto com os questionários, mas **não** usam as tabelas acima. Eles têm tabelas próprias, descritas na [seção 4.6](#46-registros-clínicos). O vínculo é feito pelo **nome** do questionário em `resources/views/assessments/index.blade.php` e em `ExportController::questionnaire()`.

### 4.6 Registros clínicos

As três tabelas abaixo seguem o mesmo padrão: uma FK `sheet_id` com `cascadeOnDelete`, campos simples e **nenhum** soft delete.

| Tabela | Model | Colunas | Tela |
|---|---|---|---|
| `medicamentos_continuos` | `MedicamentoContinuo` | `nome_comercial`, `nome_cientifico`, `dosagem`, `posologia`, `inicio` (date) | Avaliações > Uso de Medicamentos Contínuos |
| `consultas_medicas` | `ConsultaMedica` | `especialidade` (50), `data_aproximada` (date), `motivo` (text) | Avaliações > Quantas Consultas |
| `exames_adicionais` | `ExameAdicional` | `tipo_do_exame` (50), `data_exame` (date), `resultados_principais` (50) | Avaliações > Exames Adicionais |

Os nomes dessas tabelas e colunas estão em português. As tabelas mais antigas do projeto usam inglês (`students`, `daily_records`). Mantenha o idioma do módulo em que estiver trabalhando.

### 4.7 Agenda de atendimentos

A agenda guarda **regras de recorrência**, não um registro por dia. Isso evita criar centenas de linhas para um atendimento semanal.

#### `appointments`: a regra ("toda terça às 9h, até 31/12")
Model: `App\Models\Appointment` (usa `SoftDeletes`)

| Coluna | Tipo | Observação |
|---|---|---|
| `sheet_id` | FK → `sheets` (cascade) | Só fichas do próprio professor podem ser escolhidas |
| `start_at` | timestamp | Data e hora do **primeiro** atendimento, calculadas automaticamente |
| `end_at` | timestamp | Data final da recorrência, com o mesmo horário |
| `weekday` | tinyint | 0 = domingo … 6 = sábado (constantes `Appointment::SUNDAY` … `SATURDAY`) |
| `category` | smallint | 0 = Avaliação, 1 = Treinamento, 2 = Consulta, 3 = Outro |
| `status` | smallint | Sempre 0 (Agendado) na regra. A presença fica nas ocorrências. |
| `comment` | text | |

Para saber se a regra gera atendimento numa data, use `$appointment->occursOn($data)`: a data precisa estar entre `start_at` e `end_at` e cair no `weekday` da regra.

#### `appointment_occurrences`: o que aconteceu em cada dia
Model: `App\Models\AppointmentOccurrence`

| Coluna | Observação |
|---|---|
| `appointment_id` | FK (cascade) |
| `appointment_date` | O dia específico |
| `status` | 1 = Presente, 2 = Falta, 3 = Falta justificada |

- A linha **só é criada quando o professor marca a presença** no calendário. Um dia sem linha aqui significa "Agendado, sem registro".
- Há índice único em (`appointment_id`, `appointment_date`): no máximo um status por dia.
- O relatório de frequência (`App\Support\AttendanceReport`) lê exclusivamente esta tabela.

### 4.8 Lista de espera

#### `waiting_lists`
Model: `App\Models\WaitingList` (usa `SoftDeletes`)

Pessoas interessadas que **ainda não são alunos**. A tabela é independente, sem FK.

| Coluna | Observação |
|---|---|
| `name`, `phone` | Obrigatórios. O telefone é validado porque é usado para abrir o WhatsApp. |
| `priority` | smallint (0 a 32767). A lista é ordenada por esse campo. |
| `other_contact`, `comment` | Opcionais |
| `contacted_at` | `null` significa pendente; preenchido significa que a pessoa foi contatada (aba "Contatados") |

### 4.9 Estoque de equipamentos

Módulo separado, com migrations em `database/migrations/Estoque/`, models em `app/Models/Estoque/` e regras de negócio em `app/Actions/Estoque/`.

```
loanees (quem pegou)  ──<  equipment_loans (o empréstimo)  ──<  equipment_loan_items (cada equipamento)  >──  equipments
                               │                                                                          │
                     registered_by_id → users                               class_equipment_allocations >──┘
                                                                                     │
                                                                                  classes
```

| Tabela | Papel | Colunas importantes |
|---|---|---|
| `equipments` | Catálogo e estoque total | `asset_number` (patrimônio, único), `stock_quantity` |
| `loanees` | Pessoa que pegou emprestado (não precisa ser aluno) | `cpf` (11 dígitos, único, só números), `name`, `phone` |
| `equipment_loans` | O empréstimo | `loanee_id`, `registered_by_id` (usuário que registrou), `loaned_at`, `due_at`, `returned_at`, `status` |
| `equipment_loan_items` | Itens do empréstimo | `loan_id`, `equipment_id`, `quantity`, `returned_quantity`, `status` |
| `classes` | Turmas | `name` |
| `class_equipment_allocations` | Equipamentos reservados para uma turma | `class_id`, `equipment_id`, `quantity`. Único por (`class_id`, `equipment_id`). |

**Status (enums PHP em `app/Models/Estoque/Enums/`, gravados como número):**

| `EquipmentLoanStatus` | | `EquipmentLoanItemStatus` | |
|---|---|---|---|
| 0 | Open (aberto) | 0 | Loaned (emprestado) |
| 1 | Returned (devolvido) | 1 | Returned (devolvido) |
| 2 | Overdue (atrasado) | 2 | PartiallyReturned (devolvido em parte) |
| 3 | PartiallyReturned | 3 | Lost (perdido) |

**Como a disponibilidade é calculada.** Não existe coluna "disponível". O valor é calculado na hora:

```
disponível = stock_quantity
           − (quantity − returned_quantity) dos itens com status Loaned, PartiallyReturned ou Lost
           − quantity alocada em turmas
```

Isso está em `Equipment::scopeWithAvailability()` e em `CreateEquipmentLoan::availableQuantity()`. O empréstimo é criado dentro de uma transação com `lockForUpdate()`, para evitar que dois usuários emprestem a última unidade ao mesmo tempo.

**Reaproveitamento de pessoas.** Ao registrar um empréstimo, o `loanee` é localizado pelo CPF. Se ele existir, até mesmo apagado com soft delete, é restaurado e tem nome e telefone atualizados.

### 4.10 Auditoria

#### `audit_logs`: quem alterou o quê
Model: `App\Models\AuditLog`. Tela: Configurações > Auditoria (só administradores).

| Coluna | Observação |
|---|---|
| `user_id` | Quem fez a ação. `null` quando a ação veio de um comando ou seeder ("Sistema"). |
| `event` | `created`, `updated` ou `deleted` |
| `auditable_type`, `auditable_id` | Classe e ID do registro alterado (relação polimórfica) |
| `old_values`, `new_values` | JSON só com os campos que mudaram. Senhas, tokens e segredos de 2FA **nunca** são gravados. |
| `ip_address`, `url` | Origem da requisição |
| `created_at` | Não existe `updated_at`: o log não é editado |

**Como funciona.** Os models não precisam de nenhum trait. O `AppServiceProvider::configureAuditing()` registra o `App\Observers\AuditObserver` em todos os models listados em `AuditLog::MODEL_LABELS`: Student, Sheet, DailyRecord, QuestionnaireResponse, MedicamentoContinuo, ConsultaMedica, ExameAdicional, TrainingProgram, Appointment e User.

> ⚠️ Os observers do Eloquent **só disparam em operações feitas por model**: `$model->save()`, `update()`, `delete()`, `create()`, `updateOrCreate()`. Atualizações em massa pelo query builder, como `Model::query()->where(...)->update([...])`, **não** são auditadas.

### 4.11 Tabelas do framework

`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`, `sessions` e `password_reset_tokens` são criadas e gerenciadas pelo próprio Laravel. Não as altere manualmente.

---

## 5. Convenções do projeto

### 5.1 Nomes
- Tabelas no plural, colunas em `snake_case`, FKs no formato `<tabela_no_singular>_id`.
- Exceções herdadas: `training_programs_exercises` (com "s" no meio), e `loan_id` / `registered_by_id` no Estoque. Ao criar uma relação nova com nome fora do padrão, informe a FK explicitamente em `belongsTo()` ou `hasMany()`.

### 5.2 Exclusão: quem usa soft delete de verdade

O soft delete só funciona quando o **model** usa o trait `SoftDeletes`. Ter a coluna `deleted_at` não basta.

| Usa `SoftDeletes` (o registro é escondido, não apagado) | Exclusão definitiva |
|---|---|
| `students`, `appointments`, `waiting_lists`, `training_programs`, `training_programs_exercises`, `exercises`, `questionnaires`, `questionnaire_questions`, `questionnaire_responses`, todas as tabelas do Estoque | `sheets`*, `daily_records`*, `users`*, `medicamentos_continuos`, `consultas_medicas`, `exames_adicionais`, `appointment_occurrences` |

\* Essas tabelas têm a coluna `deleted_at`, mas ela nunca é preenchida.

Em consultas com `Rule::exists(...)` sobre tabelas com soft delete, lembre de filtrar com `->whereNull('deleted_at')`.

### 5.3 Datas
- No **banco**, as datas ficam no formato padrão: `Y-m-d` (date) ou `Y-m-d H:i:s` (timestamp).
- Nos **formulários**, o usuário digita `dd/mm/aaaa` (ou `dd/mm/aaaa hh:mm` no Estoque), com máscara automática em `resources/js/app.js`.
- A conversão é feita **num lugar só**: o trait `App\Http\Requests\Concerns\NormalizesDates`. O FormRequest declara quais campos são datas em `dateFields()`, e `$request->validated()` já entrega o valor pronto para o banco.
- **Exceção:** datas dentro de `questionnaire_responses.response` (por exemplo, a data da queda na Anamnese ou as datas do Perfil Bioquímico) ficam como **texto em dd/mm/aaaa**, porque a coluna é `text`.

### 5.4 Códigos numéricos
Status e categorias são gravados como **números** e traduzidos no código. Nunca compare com números soltos; use as constantes ou os enums:

```php
// Errado
$occurrence->status === 1;

// Certo
$occurrence->status === Appointment::STATUS_PRESENT;
Appointment::statuses()[$occurrence->status]; // "Presente"
```

### 5.5 Atribuição em massa
Todo model declara os campos aceitos com o atributo `#[Fillable([...])]`. Ao criar uma coluna nova que vem de formulário, **adicione-a ao `Fillable`**. Se esquecer, o Laravel ignora o campo sem avisar.

### 5.6 Validação
Cada cadastro tem um FormRequest em `app/Http/Requests/`, usado no `store` e no `update`. As regras devem refletir os limites do banco: `max:` igual ao tamanho do `string`, faixas de `integer` e listas fechadas com `Rule::in()`.

---

## 6. Receitas: como fazer as tarefas mais comuns

### 6.1 Consultar os dados de um aluno

```php
$sheet = Sheet::query()
    ->with(['student', 'user', 'dailyRecords', 'trainingPrograms.trainingProgramExercises.exercise'])
    ->where('student_id', $studentId)
    ->firstOrFail();

// Resposta de uma pergunta específica da Anamnese
$resposta = QuestionnaireResponse::query()
    ->where('sheet_id', $sheet->id)
    ->whereHas('question', fn ($q) => $q->where('key', 'caiu12Meses'))
    ->value('response'); // "1" = Sim

// Frequência dos atendimentos num período
$relatorio = AttendanceReport::forSheet($sheet, '2026-09-01', '2026-09-30');
$relatorio->attendanceRate(); // ex.: 75.0
```

### 6.2 Adicionar uma pergunta a um questionário existente
1. Acrescente o campo na classe de definição (`app/Questionnaires/...`), com um `name` **novo e único**. Esse nome vira a `key`.
2. Rode o seeder correspondente:
   ```bash
   php artisan db:seed --class=AnamneseQuestionsSeeder
   ```
   O seeder chama `QuestionnaireQuestion::syncForQuestionnaire()`, que cria as perguntas novas e atualiza o texto das existentes sem perder as respostas.
3. O formulário, a validação e o PDF passam a incluir a pergunta automaticamente.

### 6.3 Corrigir o texto de uma pergunta
Altere só o `question` (e o `label`) na definição e rode o seeder. **Não mude o `name`**: ele é a `key`, e mudá-la cria uma pergunta nova sem as respostas antigas.

### 6.4 Adicionar uma coluna a uma tabela
```bash
php artisan make:migration add_observacao_to_daily_records_table
```
Depois:
1. Escreva o `up()` e o `down()` da migration.
2. Adicione a coluna ao `#[Fillable]` do model.
3. Adicione a regra de validação no FormRequest.
4. Se for data, inclua o campo em `dateFields()`.
5. Ajuste a view e, se fizer sentido, o PDF.

### 6.5 Criar uma tabela nova ligada à ficha
1. Na migration, use `$table->foreignId('sheet_id')->constrained()->cascadeOnDelete();`.
2. No model `Sheet`, crie a relação `hasMany`.
3. Coloque as rotas dentro do grupo `can:view,sheet` em `routes/web.php`, para herdar o controle de acesso.
4. Para auditar a tabela, adicione o model em `AuditLog::MODEL_LABELS`.
5. Nas rotas aninhadas, confirme que o registro pertence à ficha da URL. Use o padrão `resolveX()` dos controllers existentes, por exemplo `$sheet->consultasMedicas()->whereKey($id)->firstOrFail()`.

### 6.6 Criar o primeiro administrador num banco novo
`php artisan db:seed` cria `test@example.com` com senha `password` e papel `admin`. **Troque essa senha** em qualquer ambiente que não seja a sua máquina. Para promover outra conta:

```bash
php artisan tinker --execute="App\Models\User::where('email', 'fulano@exemplo.com')->update(['role' => 'admin']);"
```

---

## 7. Pontos de atenção e dívidas técnicas

Problemas conhecidos, para não serem descobertos do jeito difícil:

| # | Situação | Risco | Sugestão |
|---|---|---|---|
| 1 | `sheets.student_id` não tem índice `unique` | Uma falha de concorrência poderia criar duas fichas para o mesmo aluno | Criar uma migration com `$table->unique('student_id')`, depois de verificar se já existem duplicatas |
| 2 | `sheets`, `daily_records` e `users` têm `deleted_at` sem `SoftDeletes` no model | Quem lê o schema pensa que a exclusão é reversível, mas não é | Decidir entre adicionar o trait ou remover a coluna |
| 3 | `EquipmentLoanStatus::Overdue`/`PartiallyReturned` e `EquipmentLoanItemStatus::PartiallyReturned`/`Lost` existem, mas nenhum código grava esses valores | Hoje todo empréstimo só passa por "Aberto" e "Devolvido" | Implementar devolução parcial e perda, e um job agendado que marque os atrasados |
| 4 | `classes` e `class_equipment_allocations` não têm tela | As alocações só podem ser criadas direto no banco, mas já reduzem o estoque disponível | Criar a tela ou documentar o processo manual |
| 5 | Os questionários sem classe de definição (Medicamentos, Exames, Consultas) são identificados pelo **nome** (`'Exames Adicionais'`) | Renomear o questionário no banco quebra o link da tela e o PDF | Criar constantes de nome, como já existe `AnamneseQuestionnaire::NAME` |
| 6 | Anamneses preenchidas antes de 27/10/2026 | Até então, "quantas quedas" e "quantas vezes tentou resolver" eram gravadas na mesma pergunta, e uma sobrescrevia a outra | Revisar as fichas antigas; o valor foi associado a `quantasQuedas` |
| 7 | Mistura de idiomas nas tabelas (inglês × português) | Só confusão de leitura | Manter o idioma do módulo em que estiver trabalhando |
