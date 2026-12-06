# Regras de negócio e validações

Catálogo das regras que o sistema aplica para **impedir cadastros incoerentes**. Toda regra abaixo é verificada **no servidor**. Mesmo que alguém altere a tela ou envie a requisição na mão, ela é recusada. A tela às vezes repete a regra (campos desabilitados, `min`/`max`), mas isso é só conforto para o usuário.

> **Ao alterar uma regra:** mude o Form Request (ou a classe do questionário) indicado e rode os testes. A maioria das regras abaixo tem teste, especialmente em `tests/Feature/FormCoherenceValidationTest.php`.

## Regras gerais

| Regra | Onde | Detalhe |
|---|---|---|
| **CPF válido** | `App\Rules\ValidCpf` | Confere os dígitos verificadores e rejeita sequências repetidas (`111.111.111-11`) |
| **CPF/telefone únicos ignorando máscara** | `App\Rules\UniqueDigits` | Compara só os números: `529.982.247-25` = `52998224725` |
| **Telefone brasileiro** | `App\Rules\ValidBrazilianPhone` | Só dígitos, espaço, `( ) - .` (recusa `11987654321abc`); 10 ou 11 dígitos, DDD de 11 a 99, celular começando com 9, sem todos os dígitos iguais |
| **Nome de pessoa** | `App\Rules\PersonName` | Só letras (com acentos), espaço, apóstrofo, hífen e ponto; pelo menos 2 letras |
| **Texto livre seguro** | `App\Rules\SafeText` | Letras (com acentos), números, espaço e pontuação comum (`' . , : ; ( ) / º ª ° # & + -`). Recusa HTML (`< >`), chaves, quebras de linha e outros símbolos |
| **Valor tem que ser texto** | todas as regras acima | Um campo enviado como lista (`name[]=...`) é recusado com mensagem, sem erro 500 |
| **Datas `dd/mm/aaaa`** | trait `NormalizesDates` | Rejeita datas impossíveis (31/02) e o formato ISO; converte para o banco |
| **Não antes do nascimento** | `NormalizesDates::notBeforeStudentBirthRule()` | Datas da ficha não podem ser anteriores ao nascimento do aluno |

## Alunos (`StudentRequest`)

| Campo | Regra |
|---|---|
| Nome | Obrigatório, só letras |
| CPF | Válido e único (sem considerar a máscara). É gravado só com números. Na tela tem máscara `000.000.000-00`, só visual |
| E-mail | Válido e único. Em produção, confere também se o domínio existe (DNS). É gravado em minúsculas. |
| Telefone | Brasileiro válido. Na tela tem máscara `(00) 00000-0000` / `(00) 0000-0000`, só visual |
| Nascimento | Depois de 01/01/1900 e **pelo menos 15 anos** |
| Sexo, aposentado, estado civil, escolaridade, renda | Obrigatórios. O valor enviado (`gender_id`, `retirement_status_id`, `marital_status_id`, `education_level_id`, `income_range_id`) tem que ser o **id de uma opção existente** na tabela de domínio (`exists`) |
| Ocupação | Precisa conter letras; `SafeText` |
| Rua, bairro, complemento | Opcionais; `SafeText`; até 255 caracteres |
| Número da casa | 1 a 999999 (opcional) |
| Cidade | Só letras (opcional) |
| CEP | `00000-000` ou `00000000`; recusa sequências como `00000-000` |
| Contato de emergência | Nome e telefone exigidos juntos (o parentesco também exige o nome). O telefone tem que ser diferente do telefone do aluno. Parentesco: `SafeText` |
| Campos fora do formulário | Ignorados (`is_active`, `id`, `deleted_at`... enviados na mão não são gravados): o controller só salva o que passou pela validação |

**Tabelas de domínio** (opções dos selects, editáveis no banco; detalhes em [banco-de-dados.md](banco-de-dados.md#42-alunos)):
- **Sexo:** Feminino, Masculino, Outro, Prefiro não informar.
- **Aposentado(a):** Não, Sim.
- **Estado civil:** Solteiro(a), Casado(a), Divorciado(a), Viúvo(a), União estável, Outro.
- **Escolaridade:** Fundamental incompleto/completo, Médio incompleto/completo, Técnico, Superior incompleto/completo, Pós-graduação.
- **Renda mensal (pessoa ou família):** Até 1, De 1 a 2, De 2 a 4, De 4 a 10, De 10 a 20, Acima de 20 salários mínimos. As faixas acima de 2 seguem as classes do IBGE.

Os testes `tests/Feature/StudentServerSideValidationTest.php` enviam dados adulterados direto ao servidor para garantir essas regras.

## Professores (`StoreTeacherRequest` + `TeacherValidationRules`)

| Campo | Regra |
|---|---|
| Nome | Só letras |
| E-mail | Válido, único, **em minúsculas** |
| CPF | Válido e único entre os usuários (sem considerar a máscara) |
| Nascimento | **Pelo menos 18 anos** |
| Senha | Regras padrão do Laravel, com confirmação |
| Perfil | `teacher` ou `admin` |

**Regras de gestão de contas:**
- **Ninguém** altera o próprio perfil nem desativa a própria conta.
- Alunos só podem ser transferidos para professores **ativos**.

## Ficha

### Avaliação diária (`DailyRecordRequest`)
| Campo | Faixa | Regra extra |
|---|---|---|
| PSE | `DailyRecord::PSE_MIN` a `PSE_MAX` (hoje **0 a 10**, Borg CR-10) | Para usar a escala de Borg 6–20, mude só as duas constantes |
| Pressão sistólica | 40 a 300 | **Maior que a diastólica** |
| Pressão diastólica | 20 a 200 | |
| FC máxima | 30 a 250 | **Não pode ser menor que a de repouso** |
| FC de repouso | 30 a 220 | |
| Comentário | até 255 caracteres | |

### Treinamento (`TrainingProgramRequest`)
| Campo | Regra |
|---|---|
| Início | Não antes do nascimento do aluno |
| Previsão de término | Igual ou depois do início |
| Exercícios | Pelo menos 1. Nome com letras; séries de 1 a 100; intensidade de 0 a 100; repetições de 1 a 1000; intervalo de 0 a 3600 s |

### Medicamentos, consultas e exames
| Cadastro | Datas | Textos |
|---|---|---|
| Medicamento contínuo | Início **até hoje** e não antes do nascimento | Nomes, dosagem e posologia até 50 caracteres |
| Consulta médica | Data aproximada **até hoje** e não antes do nascimento | Especialidade até 50, motivo até 500 |
| Exame adicional | Data **até hoje** e não antes do nascimento | Tipo e resultados até 50 |

### Anamnese (`AnamneseQuestionnaire`)
- Perguntas "Se sim, …" **só são validadas e salvas** quando a pergunta principal é "Sim" (`exclude_unless`).
- Quantas quedas: 1 a 365. A data da queda tem que estar **nos últimos 12 meses** e não pode estar no futuro.
- Cigarros por dia: 1 a 200. Por quantos anos fumou: 1 a 120. Há quanto tempo fuma e há quanto tempo parou: 0 a 120.
- Quantas vezes tentou resolver: 1 a 1000.
- Escalas de esforço e de dor (EVA): 1 a 10.

### Avaliação Funcional (`AvaliacaoFuncionalQuestionnaire`)
| Grupo | Faixa |
|---|---|
| PAS / PAD (repouso e teste de 6 min) | 40–300 / 20–200, **PAS > PAD** |
| Frequências cardíacas | 30–250 |
| Saturação de O₂ | 50–100 % |
| Massa corporal | 20–400 kg |
| Estatura | 50–250 cm |
| Cintura / pescoço | 30–250 / 15–80 cm |
| Massa magra, gordura, H₂O | 0–100 % |
| TMB | 500–5000 kcal |
| Flexibilidade (sentar e alcançar, ombros) | −100 a 100 cm |
| Apoio unipodal | 0–600 s |
| Alcance funcional | 0–100 cm |
| Preensão manual | 0–150 kg |
| Sentar e levantar (repetições) | 0–100 |
| Teste de 6 min: distância / pedômetro | 0–1500 m / 0–5000 passos |
| Capacidade vital | 0–10000 |

### Perfil Bioquímico (`PerfilBioquimicoQuestionnaire`)
- Para cada exame: **data e valor exigidos juntos**.
- Datas depois de 01/01/1900 e **até hoje**; a Data 2 não pode ser anterior à Data 1.
- Valor numérico positivo, com vírgula ou ponto (por exemplo `95` ou `1,25`).

## Calendário

| Regra | Onde |
|---|---|
| O aluno precisa estar **ativo** e ter ficha | `AppointmentRequest` |
| A data final não pode ser anterior a hoje e precisa incluir ao menos 1 atendimento | `AppointmentRequest` + `AppointmentController::appointmentAttributes()` |
| Presente/Falta **só do dia do atendimento em diante** | `AppointmentController@updateOccurrenceStatus` |
| Falta justificada **pode ser antecipada** | idem |
| Observação da justificativa até 1000 caracteres | idem |
| Reposição: data a partir de hoje, horário **no futuro**, **sem coincidir** com outro atendimento do aluno | `ensureRescheduleIsCoherent()` |
| Salvar de novo move a reposição; desmarcar, desfazer ou trocar o status a apaga (se ainda não tiver presença) | `discardReschedule()` |
| Filtro de professor: `all`, `mine` ou id de usuário existente | `AppointmentController@index` |

## Lista de espera (`WaitingListRequest`)
| Campo | Regra |
|---|---|
| Nome | Só letras |
| Prioridade | 0 a 32767 (menor aparece primeiro) |
| Telefone | Brasileiro válido e **único na lista** (sem considerar a máscara; desconsidera registros excluídos) |
| WhatsApp | O contato escolhido precisa virar um número `55 + DDD + número` válido |

## Estoque

### Equipamento (`StoreEquipmentRequest`)
| Campo | Regra |
|---|---|
| Patrimônio | Único (inclusive entre os excluídos) |
| Quantidade | ≥ 0 e, na edição, **≥ unidades emprestadas no momento** |
| Excluir | Bloqueado com unidades em empréstimos abertos ou reservadas para turmas |

### Empréstimo (`StoreEquipmentLoanRequest` + `CreateEquipmentLoan`)
| Campo | Regra |
|---|---|
| Responsável | Nome só com letras; CPF válido (11 dígitos); telefone brasileiro |
| Data do empréstimo | De 01/01/2000 até **hoje** |
| Devolução prevista | **Depois** da data do empréstimo |
| Itens | Pelo menos 1, sem repetir equipamento; quantidade ≥ 1 e **≤ disponível** (verificado com trava) |

## Exportações
| Regra | Valor |
|---|---|
| Máximo de alunos no PDF | `ExportController::MAX_STUDENTS_PDF` = 100 |
| Planilha | Sem limite; valores começando com `= + - @` recebem `'` para não virar fórmula |
