# Guia do desenvolvedor

Tudo o que você precisa para **rodar, testar, alterar e publicar** o sistema, e os **problemas conhecidos** para não descobri-los do jeito difícil.

- [1. Rodar o projeto pela primeira vez](#1-rodar-o-projeto-pela-primeira-vez)
- [2. Comandos do dia a dia](#2-comandos-do-dia-a-dia)
- [3. Testes automatizados](#3-testes-automatizados)
- [4. Receitas: alterações comuns](#4-receitas-alterações-comuns)
- [5. Armadilhas conhecidas](#5-armadilhas-conhecidas)
- [6. Publicação (deploy)](#6-publicação-deploy)
- [7. Decisões tomadas e por quê](#7-decisões-tomadas-e-por-quê)
- [Pontos de atenção e dívidas técnicas](#pontos-de-atenção-e-dívidas-técnicas)

---

## 1. Rodar o projeto pela primeira vez

**Pré-requisitos:** Docker com Docker Compose, Git, Node.js 20+ e npm. Não é preciso ter PHP nem MySQL instalados: eles rodam nos containers do **Laravel Sail**.

```bash
# 1. Clonar e entrar na pasta
git clone -b refatoracao-laravel13 https://github.com/FabSoftUnicentro/ECAEEF.git
cd ECAEEF

# 2. Criar o arquivo de ambiente
cp .env.example .env
```

**3. Ajustar o `.env`.** O `.env.example` ainda traz valores do modelo inicial. Para este projeto, use:

```dotenv
APP_URL=http://localhost:8000
APP_PORT=8000
APP_LOCALE=pt
APP_FALLBACK_LOCALE=pt
APP_FAKER_LOCALE=pt_BR
APP_KEY=                      # deixe vazio; será gerado no passo 6

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

```bash
# 4. Instalar as dependências PHP (usa um container temporário, sem precisar de PHP local)
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
    laravelsail/php84-composer:latest composer install --ignore-platform-reqs

# 5. Subir os containers (aplicação + MySQL)
./vendor/bin/sail up -d

# 6. Gerar a chave, criar as tabelas e os dados iniciais
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed

# 7. Instalar e compilar o CSS/JS
npm install
npm run build
```

Abra **http://localhost:8000** e entre com **`test@example.com` / `password`** (administrador criado pelo seeder).

> 💡 Dica: crie um atalho `alias sail='./vendor/bin/sail'` para digitar menos.

---

## 2. Comandos do dia a dia

> ⚠️ **Rode os comandos `artisan` dentro do container** (`sail artisan ...` ou `docker exec ecaeef-laravel.test-1 php artisan ...`). No terminal normal, o endereço do banco (`mysql`) não existe, e alguns comandos **travam sem mostrar erro**.

| Tarefa | Comando |
|---|---|
| Subir / parar os containers | `sail up -d` / `sail down` |
| Rodar os testes | `sail test` (ou `sail artisan test --filter=NomeDoTeste`) |
| Criar as tabelas novas | `sail artisan migrate` |
| Recriar o banco do zero (⚠️ **apaga tudo**) | `sail artisan migrate:fresh --seed` |
| Desenvolver o CSS com recarga automática | `npm run dev` (deixe rodando) |
| Compilar o CSS/JS para uso | `npm run build` |
| Ver as rotas | `sail artisan route:list --except-vendor` |
| Limpar os caches | `sail artisan optimize:clear` |
| Console interativo | `sail artisan tinker` |
| Formatar o código PHP (Pint) | `sail composer lint` |
| Ver o log em tempo real | `sail artisan pail` |

---

## 3. Testes automatizados

São **~150 testes** em `tests/`. Rode **antes e depois** de qualquer mudança:

```bash
sail test
```

Resultado esperado: tudo passando, com cerca de 10 testes **pulados**. Os pulados são os de autenticação em dois fatores e verificação de e-mail, recursos que estão desligados.

### Organização
| Arquivo | Cobre |
|---|---|
| `Feature/FormCoherenceValidationTest.php` | Validações de coerência (CPF, idades, PAS/PAD, datas futuras...) |
| `Feature/SharedAccessAndRolesTest.php`, `AccessControlAndAuditTest.php` | Permissões, perfis e auditoria |
| `Feature/Settings/*` | Professores, desativação, troca de senha, perfil, admin |
| `Feature/AppointmentAttendanceTest.php`, `AppointmentRescheduleTest.php` | Calendário: presença, falta justificada, reagendamento |
| `Feature/Estoque/*` | Equipamentos, empréstimos, histórico, devoluções no calendário |
| `Feature/AnamneseConditionalFieldsTest.php`, `QuestionnaireQuestionKeysTest.php` | Questionários |
| `Feature/PdfExportTest.php`, `StudentExportAndCalendarFilterTest.php` | Exportações e filtro do calendário |
| `Unit/AppointmentRecurrenceTest.php` | A regra `occursOn()` |

### Boas práticas usadas nos testes
- `use RefreshDatabase;`: cada teste começa com o banco vazio (o banco `testing`, separado do seu).
- **Datas fixas:** use `Carbon::setTestNow('2026-11-11 10:00:00')` e limpe no `tearDown()`. Testes que dependem de "hoje" quebram com o tempo.
- **Mensagem depois de redirecionar:** use `->followingRedirects()->get(...)->assertSee(...)`. Em duas requisições separadas, a mensagem *flash* se perde no ambiente de teste.
- **Downloads em CSV:** leia com `->streamedContent()` e interprete com `str_getcsv($linha, ';')`.
- Teste o comportamento **no servidor**, não só na tela. Por exemplo: um professor tentar a ação de administrador deve receber `403`.

> Os testes **não executam o JavaScript** das telas. Ao mexer em scripts (diálogos, campos condicionais), teste no navegador também.

---

## 4. Receitas: alterações comuns

| Quero... | Faça |
|---|---|
| **Adicionar uma pergunta** a um questionário | Acrescente o campo na classe em `app/Questionnaires/` com um `name` novo e rode `sail artisan db:seed --class=AnamneseQuestionsSeeder` (ou o seeder do questionário). Detalhes em [banco-de-dados.md §6.2](banco-de-dados.md#62-adicionar-uma-pergunta-a-um-questionário-existente). |
| **Corrigir o texto** de uma pergunta | Mude `question`/`label` e rode o seeder. **Nunca** mude o `name`. |
| **Mudar a escala da PSE** | `DailyRecord::PSE_MIN` e `PSE_MAX` (`app/Models/DailyRecord.php`). A tela e a validação se ajustam sozinhas. |
| **Mudar o limite do PDF de alunos** | `ExportController::MAX_STUDENTS_PDF` |
| **Incluir ou renomear uma opção** em sexo, aposentado, estado civil, escolaridade ou renda | Insira ou altere a linha na tabela de domínio (`genders`, `retirement_statuses`, `marital_statuses`, `education_levels`, `income_ranges`), de preferência numa migration. O campo `sort_order` define a ordem no select. Renomear não exige converter os alunos, porque eles apontam para o id. |
| **Pôr máscara de CPF ou telefone** em outro campo | Adicione `data-cpf-mask` ou `data-phone-mask` ao `<input>` (o script está em `resources/js/app.js`) e rode `npm run build`. A máscara é só visual; a validação continua no Form Request. |
| **Validar um texto livre** (endereço, descrição curta) | Use `new SafeText` no Form Request para recusar HTML e símbolos estranhos |
| **Mudar a idade mínima** | Aluno: `StudentRequest` (`subYears(15)`). Professor: `TeacherValidationRules` (`subYears(18)`). |
| **Criar um cadastro novo ligado à ficha** | Siga [banco-de-dados.md §6.5](banco-de-dados.md#65-criar-uma-tabela-nova-ligada-à-ficha). Lembre de colocar as rotas no grupo `can:view,sheet` e de conferir que o registro pertence à ficha. |
| **Auditar um model** | Adicione-o em `AuditLog::MODEL_LABELS` |
| **Restringir algo a administradores** | Rota dentro de `Route::middleware('can:admin')` e `@can('admin')` na tela |
| **Mudar quem pode ver as fichas** | `SheetPolicy::view()`. Hoje retorna `true` para todos os usuários logados. |
| **Usar uma cor ou classe Tailwind nova** | Depois de usar, rode `npm run build` |
| **Criar um ícone que o Flux não tem** | Crie `resources/views/flux/icon/nome-do-icone.blade.php` (copie um existente) |

### Gerar as imagens dos diagramas
Os diagramas da documentação são escritos em Mermaid dentro dos arquivos `.md`. Para regenerar as imagens em `docs/diagramas/` depois de alterá-los:

```bash
docs/diagramas/gerar.sh
```

O script extrai cada bloco Mermaid e gera `.svg` e `.png` com o `mermaid-cli` (precisa de Node e do Chromium instalados).

---

## 5. Armadilhas conhecidas

Problemas que **já aconteceram** neste projeto:

| Sintoma | Causa | Como evitar |
|---|---|---|
| `php artisan test` fica parado para sempre | Rodou fora do container; o host `mysql` não existe | Use `sail test` |
| Uma cor nova não aparece | O CSS é compilado | `npm run build` |
| Um botão faz a ação **duas vezes** depois de navegar entre telas | Script registrado de novo a cada `wire:navigate` | Use a trava `if (!window.xRegistrado)`; veja [arquitetura.md §7](arquitetura.md#7-interface-frontend) |
| Campos condicionais não somem ao chegar pelo menu | O `DOMContentLoaded` já tinha acontecido | Chame a função de inicialização também na hora |
| O clique num item não abre o diálogo | Erro de JavaScript (ex.: `querySelectorAll('[name=x]')` pegando um botão com o mesmo `name`) | Abra o console do navegador (F12) ao testar telas com script |
| Uma consulta lenta "não usa o índice" num teste com muitos dados | Estatísticas do MySQL desatualizadas depois de inserir em massa | Rode `ANALYZE TABLE` antes de medir |
| Busca trazendo resultados a mais | `orWhere` solto | Agrupe as condições: `->where(fn ($q) => $q->where(...)->orWhere(...))` |
| Migration de reversão (`down`) falha com "needed in a foreign key constraint" | O MySQL usa o índice composto para a chave estrangeira | Crie um índice simples antes de remover o composto (veja a migration `add_key_to_questionnaire_questions`) |
| Uma pessoa desativada continua usando o sistema | — | Já resolvido pelo middleware `EnsureUserIsActive`; não o remova |
| Erro 500 "Array to string conversion" ao enviar `campo[]=...` | Regra de validação fazendo `(string) $value` sem checar o tipo | Nas regras de `app/Rules/`, recuse valores que não são texto antes de convertê-los (veja `PersonName`) |
| Teste cria aluno e dá erro de coluna `gender`/`social_class` | Essas colunas viraram chaves estrangeiras | Use `'gender_id' => Gender::idFor('Feminino')` e equivalentes |

---

## 6. Publicação (deploy)

> **Situação atual:** o sistema **ainda não foi publicado**. Antes de publicar, resolva os itens marcados com 🔴 em [Pontos de atenção](#pontos-de-atenção-e-dívidas-técnicas).

**Primeira publicação (servidor novo):**
1. Clone o projeto e crie o `.env` a partir do modelo de produção: `cp .env.production.example .env`. Preencha os campos `<...>`, principalmente banco, `APP_URL` e e-mail (`MAIL_*`, necessário para "Esqueci minha senha").
2. `php artisan key:generate` (**só uma vez**) e guarde uma cópia segura do `.env`.
3. `./deploy.sh <branch>`: instala as dependências, gera o CSS/JS, roda as migrations e os questionários e recria os caches.
4. Crie o primeiro administrador: `php artisan caeef:criar-admin`. Em produção o seeder **não** cria a conta `test@example.com`.
5. Dê ao usuário do servidor web permissão de escrita em `storage/` e `bootstrap/cache/`. Rodando como root, o `deploy.sh` já devolve essas pastas ao `www-data` no final (outro usuário: `WEB_USER=nginx ./deploy.sh`). Comandos `artisan` avulsos no servidor: rode como `sudo -u www-data php artisan ...`.
6. Ative o HTTPS. O `.env` de produção exige cookie seguro (`SESSION_SECURE_COOKIE=true`).
   No servidor da Fábrica (`https://ecaeef.fabsoft.unicentro.br`), o HTTPS termina no proxy da Unicentro, que repassa as visitas em HTTP ao Nginx do container (porta 8000) pelo gateway `192.168.100.1`. Por isso o `.env` tem `TRUSTED_PROXIES=192.168.100.1`: o Laravel passa a ler o IP real de quem acessou (gravado no log de auditoria) e, com `APP_URL` em `https://`, gera todos os links em HTTPS (ver `AppServiceProvider::configureProxy`).
7. Garanta o **OPcache** ligado no PHP.
8. Não é preciso processo de fila (*queue worker*): nada usa fila.
9. Agende um backup automático diário do banco. Os dados são de saúde e são sensíveis (LGPD).

**Publicações seguintes:** `./deploy.sh <branch>`. O script:
- recusa rodar se o `.env` não estiver em produção (`APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` preenchido) ou se houver arquivos alterados direto no servidor;
- coloca o sistema em manutenção, só avança a branch (`--ff-only`) e faz **backup do banco** (em `storage/app/private/backups/`) antes das migrations;
- rodando como root, devolve `storage/` e `bootstrap/cache/` ao usuário do site (`www-data`), para os arquivos criados no deploy não travarem logs e caches;
- se algum passo falhar, para e deixa o sistema em manutenção, para ninguém usar uma versão pela metade. Depois de corrigir, rode de novo ou libere com `php artisan up`.

---

## 7. Decisões tomadas e por quê

Para você não desfazer, sem querer, algo que foi escolhido de propósito:

| Decisão | Motivo |
|---|---|
| Todo professor abre e preenche **qualquer ficha**; transferir aluno é só do administrador | Pedido da coordenação: a clínica trabalha em equipe |
| **Calendário compartilhado**, com filtro por professor ("Todos" é o padrão) | Todos precisam ver a agenda inteira; o filtro alivia a tela quando há muitos atendimentos |
| Presença/falta **só a partir do dia**; falta justificada **pode ser antecipada** | Não faz sentido marcar presença no futuro, mas o aluno pode avisar a falta antes |
| Reposição = atendimento **avulso** ligado à falta | Pode cair em qualquer dia e horário, sem mexer na recorrência original |
| PSE na escala **Borg CR-10 (0–10)** | É a mais usada; trocar é só mudar as constantes |
| Renda em **faixas de salário mínimo** | Pedido da clínica; as faixas acima de 2 SM batem com as classes do IBGE |
| Sexo, aposentado, estado civil, escolaridade e renda em **tabelas de domínio** | Pedido da equipe (normalização): as opções mudam sem alterar código e renomear não quebra cadastros |
| Máscaras de CPF e telefone **só na tela** | O CPF é gravado só com números; a validação fica sempre no servidor, porque a tela pode ser alterada pelo usuário |
| Idade mínima: **15** (aluno) e **18** (professor) | Pedido da clínica |
| Telefone **único na lista de espera** (mas não entre alunos) | Evita a mesma pessoa duas vezes na fila; entre alunos, o CPF já identifica, e familiares podem dividir o telefone |
| **Desativar** contas em vez de apagar | Preserva o histórico (fichas, empréstimos, auditoria) |
| PDF de alunos limitado a **100** + planilha CSV | O Dompdf não aguenta listas grandes; a planilha é rápida e sem limite |
| Planilha em **CSV com `;` e BOM UTF-8**, sem biblioteca | Abre direto no Excel em português; dispensa dependências |
| Cadastro público **desligado** | Quem cria contas é o administrador |

---

## Pontos de atenção e dívidas técnicas

🔴 = resolver antes de publicar · 🟡 = importante · ⚪ = melhoria

| | Situação | Risco | Sugestão |
|---|---|---|---|
| 🔴 | Branch **`equipments`** (colega de equipe) tem **outra implementação do estoque**, com as mesmas tabelas (`classes`, `loanees`, `equipment_loans`, `equipment_loan_items`) | Juntar as duas no `main` gera conflitos e migrations que falham | Combinar qual versão fica antes de qualquer merge |
| 🔴 | `.env.example` desatualizado: `APP_KEY= tatu`, `APP_LOCALE=en`, `DB_CONNECTION=sqlite` | Ambiente novo em inglês e com outro banco; o `key:generate` pode falhar; o **CI do GitHub** usa esse arquivo | Atualizar com os valores da seção 1 |
| 🟡 | Fuso horário `UTC` (`config/app.php`) | Depois das 21h no Brasil, "hoje" já é amanhã: afeta as regras de presença, de data futura e o "Hoje" do calendário | Mudar para `America/Sao_Paulo`, conferindo como ficam os horários já gravados |
| 🟡 | Auditoria não cobre presenças, lista de espera, equipamentos e empréstimos | Não dá para saber quem marcou uma presença ou excluiu um equipamento | Adicionar esses models a `AuditLog::MODEL_LABELS` |
| 🟡 | `audit_logs` cresce sem limite | Com milhões de linhas, a tela de auditoria fica lenta | Definir um prazo de retenção (por exemplo, apagar registros com mais de N anos) |
| 🟡 | Volume do calendário | Com centenas de alunos, um mês tem milhares de cartões (~6 MB de HTML com 600 alunos) | O filtro por professor já ajuda; se crescer mais, considerar a visão semanal |
| ⚪ | `sheets.student_id` sem índice `unique` | Uma corrida rara poderia criar duas fichas para o mesmo aluno | Migration com `unique('student_id')` |
| ⚪ | `sheets`, `daily_records` e `users` têm `deleted_at`, mas os models não usam `SoftDeletes` | Engana quem lê o schema | Remover as colunas ou adicionar o trait |
| ⚪ | Status de estoque `Overdue`, `PartiallyReturned` e `Lost` existem, mas nada os grava | A devolução é sempre total | Implementar devolução parcial e perda, se a clínica precisar |
| ⚪ | Turmas (`classes`, `class_equipment_allocations`) sem tela | As reservas só podem ser criadas direto no banco, mas já reduzem a disponibilidade | Criar a tela (a branch `equipments` tem uma versão) |
| ⚪ | Os questionários Medicamentos/Exames/Consultas são identificados pelo **nome** | Renomear no banco quebra o link e o PDF | Criar constantes de nome |
| ⚪ | 2FA e verificação de e-mail desligados | — | Podem ser ligados em `config/fortify.php`; os testes já existem |
| ⚪ | O CI (`.github/workflows/tests.yml`) tem um passo de licença do Flux Pro, que o projeto não usa | Pode falhar sem os *secrets* | Remover o passo |
