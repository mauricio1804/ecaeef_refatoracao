# Como as coisas funcionam

Este documento explica, módulo por módulo, **o que acontece por trás de cada tela**: de onde vêm os dados, o que é calculado e por que foi feito assim. Ele foi escrito para quem vai manter o sistema e nunca o viu antes.

Cada seção termina com **"Onde está no código"**, para você ir direto ao arquivo certo.

- [Alunos](#alunos)
- [Ficha do aluno](#ficha-do-aluno)
- [Questionários](#questionários)
- [Calendário](#calendário)
- [Lista de espera](#lista-de-espera)
- [Estoque](#estoque)
- [Contas, perfis e desativação](#contas-perfis-e-desativação)
- [Auditoria](#auditoria)
- [Exportações](#exportações)

---

## Alunos

**O que é:** o cadastro das pessoas atendidas pela clínica (os pacientes encaminhados pelo SUS). Aqui "aluno" é o paciente; não confunda com aluno da universidade.

**Como funciona:**
- O CPF é guardado **só com números**; na tela o campo tem máscara `000.000.000-00` (só visual, `data-cpf-mask` em `resources/js/app.js`), e o servidor tira tudo que não é dígito antes de gravar. A unicidade compara só os dígitos (`UniqueDigits`), então "529.982.247-25" e "52998224725" são o mesmo CPF.
- O e-mail é guardado em minúsculas.
- Os telefones têm máscara na tela (`data-phone-mask`): `(00) 0000-0000` para fixo e `(00) 00000-0000` para celular. Eles são gravados como chegam, com a máscara; a validação e a unicidade comparam só os dígitos.
- **Nenhuma regra depende da tela.** Quem altera a página ou envia a requisição na mão esbarra nas mesmas validações do `StudentRequest`. Veja [regras-de-negocio.md](regras-de-negocio.md#alunos-studentrequest).
- Sexo, aposentadoria, estado civil, escolaridade e renda mensal são **tabelas de domínio** (`genders`, `retirement_statuses`, `marital_statuses`, `education_levels`, `income_ranges`) ligadas ao aluno por chave estrangeira. A renda é medida em **salários mínimos**. Veja [banco-de-dados.md](banco-de-dados.md#42-alunos).
- O endereço tem **complemento** (apto, bloco, referência), opcional.
- **Desativar** um aluno não apaga nada: marca `is_active = false` e faz *soft delete* (preenche `deleted_at`). Ele some das listas, mas o histórico fica no banco.
- A **busca** (nome, CPF, e-mail ou telefone) é uma só (`Student::scopeSearch`) e é usada pela lista, pela planilha e pelo PDF, para os três sempre mostrarem os mesmos alunos.

**Onde está no código:** `StudentController`, `StudentRequest`, `app/Models/Student.php`, `resources/views/student.blade.php` e `students/`.

---

## Ficha do aluno

**O que é:** o "prontuário" do aluno. Quase todo dado clínico pertence à **ficha** (`sheets`), e não direto ao aluno.

```
Aluno ──1:1── Ficha ──N:1── Professor responsável
                │
                ├── Avaliações diárias
                ├── Treinamentos (com exercícios)
                ├── Respostas de questionários
                ├── Medicamentos, consultas e exames
                └── Atendimentos do calendário
```

**Como funciona:**
- A ficha é criada **na primeira vez** que alguém clica em "Ficha" na lista de alunos (`firstOrCreate` pelo aluno). **Quem abriu primeiro vira o professor responsável.**
- Depois disso, **qualquer professor** abre e preenche a ficha, mas o responsável **só muda quando um administrador transfere** (Configurações → Admin). A transferência só troca o `user_id` da ficha; todo o histórico vai junto.
- As rotas aninhadas, como `/sheets/12/daily-records/34/edit`, **sempre conferem** se o registro 34 pertence mesmo à ficha 12. Isso evita editar o registro de outro aluno trocando o número na URL. Exemplo: `$sheet->consultasMedicas()->whereKey($id)->firstOrFail()`.
- Datas de exames, consultas, medicamentos e treinos **não podem ser anteriores ao nascimento do aluno** (`NormalizesDates::notBeforeStudentBirthRule()`).

**Aba Frequência:** lê as presenças registradas no calendário. A taxa de presença é:

```
taxa = presenças ÷ (presenças + faltas + faltas justificadas) × 100
```

Dias apenas "agendados", sem registro, **não entram** na conta.

**Onde está no código:** `SheetController`, `DailyRecordController`, `TreinamentoController`, `MedicamentosContinuosController`, `ConsultasMedicasController`, `ExamesAdicionaisController`, `app/Support/AttendanceReport.php`, `resources/views/sheet.blade.php`.

---

## Questionários

Existem seis "questionários" na tela de Avaliações, mas eles funcionam de **duas formas diferentes**:

| Questionário | Como é guardado |
|---|---|
| Anamnese, Avaliação Funcional, Perfil Bioquímico | Perguntas e respostas genéricas (`questionnaire_questions` + `questionnaire_responses`), definidas por uma classe em `app/Questionnaires/` |
| Uso de Medicamentos Contínuos, Exames Adicionais, Quantas Consultas | Tabelas próprias (`medicamentos_continuos`, `exames_adicionais`, `consultas_medicas`), com uma lista e um cadastro cada |

### Os definidos por classe
- **Uma lista de campos** na classe gera tudo: a tela, a validação, os nomes nos erros, a gravação e o PDF (veja [arquitetura.md](arquitetura.md#6-questionários-definidos-em-código)).
- Cada pergunta tem uma **`key`** fixa (o `name` do campo). A resposta é encontrada por ela, nunca pelo texto da pergunta. Assim dá para corrigir o texto sem perder as respostas.
- Toda resposta é gravada como **texto**. "Sim" e "Não" viram `"1"` e `"0"`, e as datas ficam como `dd/mm/aaaa`.

### Perguntas condicionais (Anamnese)
Um campo com `'depends_on' => 'caiu12Meses'` só vale quando "Caiu nos últimos 12 meses?" é **Sim** (`1`). Isso é garantido em três lugares:

1. **Na tela:** um script esconde e desabilita o campo enquanto a resposta principal não for "Sim" (atributo `data-depends-on`).
2. **No servidor:** a regra `exclude_unless:caiu12Meses,1` **descarta** o campo se a principal não for "Sim". Mesmo que alguém envie o valor, ele não é salvo.
3. **No PDF:** perguntas "Se sim…" respondidas "Não" não aparecem.

Exemplos: "Fuma?" = Sim → "quantidade por dia" e "há quanto tempo fuma"; "Já fumou?" = Sim → "por quantos anos" e "parou há quantos anos".

### Avaliação Funcional e Perfil Bioquímico
- A Avaliação Funcional tem **faixas fisiológicas** por campo: pressão de 40 a 300 / 20 a 200 com sistólica maior que diastólica, saturação de 50 a 100%, percentuais de 0 a 100, estatura de 50 a 250 cm etc.
- O Perfil Bioquímico tem pares **data + valor** por exame (glicemia, insulina, creatinina, CT, HDL, LDL, TG). Data e valor são exigidos juntos, a data não pode estar no futuro e a "Data 2" não pode ser anterior à "Data 1".

**Onde está no código:** `app/Questionnaires/*`, `AnamneseController`, `AvaliacaoFuncionalController`, `PerfilBioquimicoController`, `resources/views/assessments/`, `database/seeders/*QuestionsSeeder.php`.

---

## Calendário

É o módulo mais elaborado. Vale entender os **três conceitos** antes de mexer.

### 1. A regra de recorrência (`appointments`)
Quando alguém agenda "toda quarta às 8h até 30/12", o sistema grava **uma única linha**, e não uma por semana:

| Campo | Exemplo |
|---|---|
| `weekday` | 3 (quarta) |
| `start_at` | 2026-11-11 08:00 (o **primeiro** atendimento) |
| `end_at` | 2026-12-30 08:00 |

**Como o primeiro atendimento é calculado:** parte de *hoje* no horário escolhido, avança dia a dia até cair no dia da semana pedido e, se esse momento já passou, pula uma semana. Se a data final não incluir nenhum atendimento, o sistema avisa.

**"Tem atendimento neste dia?"** é respondido por `Appointment::occursOn($data)`: a data está entre `start_at` e `end_at` **e** é o mesmo dia da semana.

### 2. A ocorrência (`appointment_occurrences`)
Só existe uma linha aqui **quando alguém marca algo** naquele dia:

| Situação no calendário | O que há no banco |
|---|---|
| Agendado (cinza) | **Nenhuma linha** |
| Presente (verde) | `status = 1` |
| Falta (vermelho) | `status = 2` |
| Falta justificada (amarelo) | `status = 3`, com `note` opcional e `rescheduled_appointment_id` se foi reagendado |

**Desfazer marcação** = **apagar** essa linha. O dia volta a ser "Agendado".

### 3. A reposição (reagendamento)
Ao registrar uma falta justificada com "Reagendar", o sistema cria um **novo `appointment` avulso**, de um dia só (`start_at = end_at` = nova data e hora), e guarda o id dele na ocorrência (`rescheduled_appointment_id`).

```mermaid
flowchart LR
    A["Atendimento recorrente<br/>toda quarta 8h"] --> O["Ocorrência de 18/11<br/>status = falta justificada<br/>note = 'consulta médica'"]
    O -- "rescheduled_appointment_id" --> R["Atendimento avulso<br/>20/11 às 16h45<br/>(Reposição)"]
```

**Regras de coerência da reposição:**
- A nova data e hora precisam estar no **futuro** e **não podem coincidir** com outro atendimento do mesmo aluno.
- Salvar de novo **move** a mesma reposição; não cria outra.
- A reposição é apagada se o usuário desmarca "Reagendar", desfaz a marcação, troca o status ou exclui a recorrência original, **a menos que ela já tenha presença registrada** (aí ela aconteceu e é mantida).

### Regras de presença
| Data do atendimento | Presente / Falta | Falta justificada | Desfazer |
|---|:-:|:-:|:-:|
| Hoje ou passado | ✅ | ✅ | ✅ |
| Futuro | ❌ | ✅ (aviso antecipado) | ✅ |

A regra é aplicada **no servidor** (`AppointmentController@updateOccurrenceStatus`); a tela só desabilita as opções para guiar o usuário.

### Como a grade do mês é montada (e por que é rápida)
A grade mostra de domingo a sábado e cobre o mês inteiro, por isso inclui dias do mês anterior e do seguinte (42 dias no máximo). Para não testar todos os atendimentos contra todos os dias, o controller:
1. busca de uma vez os atendimentos que tocam o período, já com as ocorrências do período;
2. **agrupa por dia da semana** e indexa as ocorrências **por data**;
3. para cada dia, olha só os atendimentos daquele dia da semana.

Com 600 alunos, isso levou a montagem de 2,6 s para 0,27 s. **Mantenha esse formato** se for mexer.

### Filtro por professor e devoluções
- O filtro ("Todos", "Meus alunos" ou um professor) fica guardado na **sessão** (`calendar.teacher`). Trocar de mês ou salvar uma presença não perde a escolha.
- As **devoluções de equipamentos** previstas aparecem em **azul-bebê** no dia do `due_at`, e é possível confirmar a devolução pelo calendário. Elas não dependem do filtro.

**Onde está no código:** `AppointmentController`, `AppointmentRequest`, `app/Models/Appointment.php`, `AppointmentOccurrence.php`, `resources/views/appointments/index.blade.php` (a tela e os diálogos, com o JavaScript no fim do arquivo).

---

## Lista de espera

**O que é:** pessoas interessadas que **ainda não são alunos**.

**Como funciona:**
- A ordem é pela **prioridade** (o menor número aparece primeiro) e, com a mesma prioridade, pelos cadastros mais recentes.
- O **telefone é único** na lista (comparando só os dígitos). Registros excluídos não contam.
- "Contatado" é só ter `contacted_at` preenchido. Há duas abas: Não contatados e Contatados.

**Contato pelo WhatsApp, passo a passo:**
1. O botão envia o id da pessoa (e qual número usar, se houver "outro contato") para o servidor, via `fetch`.
2. O servidor valida o número, monta `https://wa.me/55DDDNUMERO?text=...` com a mensagem pronta ("Olá, {nome}! Tudo bem? Entramos em contato sobre a lista de espera da Clínica Escola de Educação Física.") e marca a pessoa como contatada.
3. O navegador abre o link numa **nova aba**. A aba é aberta *antes* da resposta do servidor (vazia) e depois recebe o endereço, porque os navegadores bloqueiam janelas abertas depois de uma espera.

> O script dessa tela é registrado **uma única vez por documento**. Antes ele se acumulava a cada troca de aba, e o WhatsApp abria duas vezes (veja [arquitetura.md §7](arquitetura.md#7-interface-frontend)).

**Onde está no código:** `WaitingListController`, `WaitingListRequest`, `resources/views/waiting-lists/`.

---

## Estoque

### Disponibilidade: calculada, nunca guardada
Não existe uma coluna "disponível". O valor é calculado sempre que necessário:

```
disponível = estoque total (stock_quantity)
           − unidades emprestadas e ainda não devolvidas
             (quantity − returned_quantity dos itens Emprestado, Devolvido parcialmente ou Perdido)
           − unidades reservadas para turmas (class_equipment_allocations)
```

Isso está em `Equipment::scopeWithAvailability()` (para listas) e em `Equipment::unitsInUse()` (para um equipamento). O índice `(equipment_id, status)` em `equipment_loan_items` deixa esse cálculo rápido.

### Registrar um empréstimo (`CreateEquipmentLoan`)
Tudo acontece numa **transação**, com **trava** (`lockForUpdate`) nos equipamentos envolvidos:
1. trava os equipamentos e confere a disponibilidade de cada item;
2. encontra o responsável pelo **CPF**; se ele existir, mesmo excluído, é restaurado e tem nome e telefone atualizados;
3. cria o empréstimo e os itens.

A trava garante que **duas pessoas emprestando a última unidade ao mesmo tempo** não deixem o estoque negativo: a segunda espera a primeira terminar e então recebe "possui apenas 0 unidade(s) disponível(is)".

### Devolução (`ReturnEquipmentLoan`)
Marca **todos** os itens como devolvidos (`returned_quantity = quantity`) e o empréstimo como `Returned`, com `returned_at = agora`. Pode ser feita pela lista de empréstimos ou pelo calendário. Devolver de novo um empréstimo já devolvido não faz nada.

### Editar e excluir equipamentos
- **Editar:** a quantidade não pode ficar abaixo de `unitsInUse()`. A verificação usa a mesma trava do empréstimo.
- **Excluir:** é *soft delete*, bloqueado enquanto houver unidades em empréstimos abertos ou reservadas para turmas. Os empréstimos antigos continuam mostrando o equipamento, porque a relação usa `withTrashed()`. O número de patrimônio de um excluído **continua reservado**.

### Histórico
- A aba "Em aberto" é ordenada pelo **prazo mais próximo**; "Atrasado" quer dizer que o prazo passou.
- A aba "Histórico" é ordenada pela **devolução mais recente** e mostra "No prazo" ou "Com atraso" (devolução depois de `due_at`).

**Onde está no código:** `app/Models/Estoque/*`, `app/Actions/Estoque/*`, `app/Http/Controllers/Estoque/*`, `app/Http/Requests/Estoque/*`, `resources/views/estoque/`, `database/migrations/Estoque/`.

---

## Contas, perfis e desativação

| Ação | Quem | O que acontece |
|---|---|---|
| Cadastrar professor | Admin | Cria a conta com o perfil escolhido. CPF único (só dígitos), maior de 18 anos |
| Mudar perfil | Admin | `role` passa a ser `teacher` ou `admin`. **Não vale para a própria conta** |
| Desativar | Admin | Preenche `deactivated_at`. **Não vale para a própria conta** |
| Reativar | Admin | Limpa `deactivated_at` |

**Uma conta desativada:**
- não consegue entrar (bloqueio no `Fortify::authenticateUsing`);
- é **desconectada na próxima requisição**, se estiver logada (middleware `EnsureUserIsActive`), inclusive com "lembrar de mim";
- continua dona dos alunos (as fichas não mudam) até um administrador transferir;
- some da lista de professores para transferência.

Como ninguém altera nem desativa a própria conta, sempre resta pelo menos um administrador: quem fez a alteração.

**Onde está no código:** `TeacherController`, `AdminController`, `app/Http/Middleware/EnsureUserIsActive.php`, `FortifyServiceProvider`, `resources/views/pages/settings/teachers.blade.php`.

---

## Auditoria

- O `AuditObserver` "escuta" os models listados em `AuditLog::MODEL_LABELS` e grava uma linha a cada criação, alteração ou exclusão.
- Guarda **só os campos que mudaram** (valores antigos e novos), quem fez, o IP e a URL. Senhas, tokens e segredos de 2FA são removidos antes de gravar.
- A tela fica em Configurações → Auditoria (só administradores), com filtro por tipo de registro e por evento.
- **Limitações** (importante saber):
  - só dispara para operações **via model** (`save`, `create`, `update`, `delete`); `Model::query()->update(...)` em massa **não é auditado**;
  - presenças, lista de espera, equipamentos e empréstimos **não estão** na lista de models auditados.

**Onde está no código:** `app/Observers/AuditObserver.php`, `app/Models/AuditLog.php`, `AppServiceProvider::configureAuditing()`, `AuditLogController`.

---

## Exportações

| O quê | Formato | Observação |
|---|---|---|
| Frequência da ficha | PDF | Respeita o período filtrado na aba Frequência |
| Cada questionário | PDF | Anamnese oculta os "Se sim…" respondidos "Não" |
| Alunos | PDF | **Até 100**; acima disso o sistema sugere a busca ou a planilha |
| Alunos | Planilha (CSV para Excel) | Todos, com 22 colunas; respeita a busca |

Todos os PDFs usam o mesmo layout (`components/pdf/layout.blade.php`), com cabeçalho, número da página e o aviso de dados sensíveis (LGPD) no rodapé.

**Onde está no código:** `ExportController`, `app/Support/PdfExporter.php`, `resources/views/exports/`.
