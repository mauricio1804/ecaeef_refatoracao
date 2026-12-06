# Arquitetura

Este documento explica **como o código está organizado** e **o caminho que uma ação do usuário percorre** até virar dado no banco. Ele vem antes de mexer em qualquer coisa. Para os detalhes de cada módulo, veja [funcionamento.md](funcionamento.md); para as tabelas, [banco-de-dados.md](banco-de-dados.md).

---

## 1. Visão em uma frase

É uma aplicação **Laravel monolítica**: o mesmo projeto gera as páginas HTML no servidor (Blade) e guarda os dados em MySQL. **Não há API separada nem framework JavaScript** (React, Vue etc.). O pouco de JavaScript que existe fica dentro das próprias telas, para máscaras, diálogos e campos condicionais.

```mermaid
flowchart LR
    N[Navegador] -- "1 requisição HTTP" --> R[Rotas<br/>routes/web.php]
    R --> M[Middlewares<br/>login, conta ativa, permissão]
    M --> C[Controller]
    C -- "2 valida" --> FR[Form Request<br/>+ Rules]
    C -- "3 regra de negócio" --> A[Models / Actions / Support]
    A -- "4 SQL" --> DB[(MySQL)]
    A -. "evento" .-> O[AuditObserver<br/>grava auditoria]
    C -- "5 resposta" --> V[View Blade<br/>ou redirecionamento]
    V --> N
```

---

## 2. Onde fica cada coisa

```
app/
├── Actions/
│   ├── Estoque/            CreateEquipmentLoan, ReturnEquipmentLoan (regras com transação e trava)
│   └── Fortify/            ResetUserPassword (troca de senha pelo link do e-mail)
├── Concerns/               Regras de validação compartilhadas (senha, perfil, professor)
├── Http/
│   ├── Controllers/        Um controller por tela/assunto; Estoque/ separado
│   ├── Middleware/         EnsureUserIsActive (desconecta contas desativadas)
│   └── Requests/           Form Requests (validação); Concerns/NormalizesDates (datas dd/mm/aaaa)
├── Livewire/Actions/       Logout
├── Models/                 Models do domínio; Estoque/ com os models e Enums do estoque
├── Observers/              AuditObserver (auditoria automática)
├── Policies/               SheetPolicy (acesso à ficha)
├── Providers/              AppServiceProvider (gate "admin", auditoria, migrations do Estoque)
│                           FortifyServiceProvider (login, telas de autenticação, limites de tentativas)
├── Questionnaires/         Definição dos questionários (campos, regras, textos)
├── Rules/                  Regras de validação: ValidCpf, ValidBrazilianPhone, PersonName, SafeText, UniqueDigits
└── Support/                AttendanceReport (frequência), PdfExporter (PDF com Dompdf)

database/
├── migrations/             Estrutura das tabelas (+ Estoque/ numa subpasta)
├── seeders/                Usuário admin inicial, questionários e perguntas
└── factories/              Dados falsos para testes

resources/
├── css/app.css             Tailwind 4 + classes próprias (app-button, app-card, app-input...)
├── js/app.js               Máscaras de data (data-date-mask), CPF (data-cpf-mask) e telefone (data-phone-mask)
└── views/                  Telas Blade (veja abaixo)

lang/pt, lang/pt.json       Traduções (o sistema roda em português)
routes/web.php              Todas as rotas da aplicação
routes/settings.php         Rotas de configurações (perfil, segurança, aparência)
tests/                      Testes automatizados (Feature e Unit)
docs/                       Esta documentação
```

### As telas (`resources/views`)

| Pasta ou arquivo | Tela |
|---|---|
| `dashboard.blade.php` | Início, com atalhos para os módulos |
| `student.blade.php`, `students/` | Lista, cadastro e edição de alunos |
| `sheet.blade.php`, `sheets/partials/` | Ficha do aluno (abas Avaliações diárias, Treinamentos, Frequência) |
| `dailyRecords/`, `treinamentos/` | Formulários da avaliação diária e do treinamento |
| `assessments/` | Questionários (Anamnese, Avaliação Funcional, Perfil Bioquímico) |
| `medicamentos-continuos/`, `consultas-medicas/`, `exames-adicionais/` | Registros clínicos |
| `appointments/index.blade.php` | Calendário (inclui os diálogos de presença e devolução) |
| `waiting-lists/` | Lista de espera |
| `estoque/` | Equipamentos e empréstimos |
| `pages/settings/` | Configurações (perfil, segurança, aparência, professores, admin, auditoria) |
| `pages/auth/` | Login, recuperação de senha |
| `exports/` + `components/pdf/layout.blade.php` | Modelos dos PDFs |
| `layouts/` | Esqueleto das páginas (barra lateral, cabeçalho) |
| `flux/icon/` | Ícones personalizados que o Flux não traz |

---

## 3. O caminho de uma requisição, com um exemplo real

**Situação:** um professor salva uma avaliação diária na ficha do aluno 12.

1. **Rota** (`routes/web.php`): `POST /sheets/12/daily-records` → `DailyRecordController@store`. Ela está dentro de dois grupos: `auth` (precisa estar logado) e `can:view,sheet` (passa pela `SheetPolicy`).
2. **Middlewares**, em ordem:
   - `auth`: não logado vai para o login;
   - `EnsureUserIsActive`: se a conta foi desativada, desconecta;
   - `can:view,sheet`: pergunta à `SheetPolicy` se o usuário pode acessar a ficha. Hoje **todo usuário logado pode**.
3. **Ligação automática de modelo:** o `{sheet}` da URL vira um objeto `Sheet` carregado do banco. Se o id não existir, a resposta é **404**.
4. **Validação:** o controller recebe um `DailyRecordRequest`. Antes de o método rodar, o Laravel aplica as `rules()`: faixas, PAS > PAD, FC máx ≥ FC repouso. Se algo falha, o usuário **volta para o formulário** com as mensagens e o que já tinha digitado (`old()`), e o controller nem é executado.
5. **Controller:** pega `$request->validated()`, só os campos validados, e cria o registro com `sheet_id` da URL. **Nunca** confie num `sheet_id` vindo do formulário.
6. **Auditoria:** ao salvar, o `AuditObserver` grava em `audit_logs` quem fez, o quê e de onde. Ninguém precisa chamar isso; acontece sozinho.
7. **Resposta:** redireciona para a ficha com `->with('status', 'Avaliação diária cadastrada com sucesso.')`. A view mostra essa mensagem uma vez (ela é do tipo *flash*).

Esse padrão se repete em quase todo o sistema. Ao criar algo novo, copie a estrutura de um módulo parecido.

---

## 4. Autenticação e autorização

### Autenticação (quem é você?)
Feita pelo **Laravel Fortify** (`app/Providers/FortifyServiceProvider.php`, `config/fortify.php`).

| Recurso | Situação |
|---|---|
| Login com e-mail e senha | ✅ Com bloqueio de **conta desativada** e limite de 5 tentativas por minuto |
| Recuperação de senha por e-mail | ✅ |
| Cadastro público | ❌ Desligado de propósito: quem cria contas é o administrador |
| Verificação de e-mail e autenticação em 2 fatores | ⏸️ Desligadas; o código existe e pode ser ligado em `config/fortify.php` |

### Autorização (o que você pode fazer?)
Três mecanismos, todos simples:

| Mecanismo | Onde | Para quê |
|---|---|---|
| Gate **`admin`** | `AppServiceProvider` (`$user->isAdmin()`) | Rotas do grupo `can:admin` e `@can('admin')` nas telas |
| **`SheetPolicy`** | `app/Policies/SheetPolicy.php` | Acesso às rotas `/sheets/{sheet}/...`. Hoje libera qualquer usuário logado. Se um dia a regra mudar (por exemplo, "só o responsável"), **é só mudar esse método**. |
| **`EnsureUserIsActive`** | `app/Http/Middleware/`, registrado em `bootstrap/app.php` | Desconecta, a cada requisição, quem foi desativado |

**Matriz de permissões atual:**

| Ação | Professor | Administrador |
|---|:-:|:-:|
| Alunos, fichas, questionários, calendário completo, lista de espera, estoque, exportações | ✅ | ✅ |
| Cadastrar professor, mudar perfil, desativar/reativar conta | ❌ | ✅ (nunca a própria conta) |
| Transferir aluno de professor | ❌ | ✅ |
| Auditoria | ❌ | ✅ |

> ⚠️ Esconder um botão na tela **não** é segurança. Toda ação restrita é verificada também **no servidor** (rota, Form Request ou controller). Os testes em `tests/Feature/SharedAccessAndRolesTest.php` e `Settings/TeacherDeactivationTest.php` garantem isso.

---

## 5. Validação e datas

- **Toda** entrada de formulário passa por um Form Request (`app/Http/Requests/`) ou por `$request->validate([...])` no controller.
- As regras reutilizáveis ficam em `app/Rules/`:
  - `ValidCpf`: confere os dígitos verificadores;
  - `ValidBrazilianPhone`: só dígitos e pontuação de telefone, DDD e número de celular ou fixo;
  - `PersonName`: só letras;
  - `SafeText`: texto livre sem HTML nem símbolos estranhos (endereço, ocupação, parentesco);
  - `UniqueDigits`: único **comparando só os dígitos**, para "529.982.247-25" e "52998224725" contarem como o mesmo número.
- **Datas:** o usuário digita `dd/mm/aaaa`, e o banco guarda `aaaa-mm-dd`. Quem converte é o trait `NormalizesDates`: o Form Request lista os campos em `dateFields()` e `validated()` já devolve a data convertida. Ele também oferece `notBeforeStudentBirthRule()`, que impede datas anteriores ao nascimento do aluno da ficha.
- **A tela nunca é a proteção.** Máscaras, `maxlength`, `required` e selects existem só para ajudar o usuário; qualquer um pode alterá-los pelo navegador. Toda regra precisa estar no Form Request. As regras de `app/Rules/` também recusam valores que não são texto (`campo[]=...`), para não gerar erro 500.
- O catálogo completo das regras está em [regras-de-negocio.md](regras-de-negocio.md).

---

## 6. Questionários: definidos em código

Anamnese, Avaliação Funcional e Perfil Bioquímico **não** têm uma tabela por pergunta. Cada um tem uma **classe de definição** em `app/Questionnaires/` com, para cada campo:

```php
[
    'name' => 'fumaCigarro',          // identificador fixo; vira a "key" no banco
    'question' => 'Fuma?',            // texto gravado em questionnaire_questions
    'label' => 'Fuma?',               // texto exibido na tela
    'type' => 'select-bool',          // como desenhar o campo
    'rules' => ['nullable'],          // validação
    'options' => ['Não' => 0, 'Sim' => 1],
    'depends_on' => '...',            // (opcional) só vale se o campo indicado for "Sim"
]
```

Dessa única lista saem **o formulário, a validação, os nomes nas mensagens de erro, a gravação e o PDF**. Para criar ou alterar perguntas, veja a receita em [banco-de-dados.md](banco-de-dados.md#62-adicionar-uma-pergunta-a-um-questionário-existente). A regra de ouro: **nunca mude o `name` de um campo existente**, porque é por ele que as respostas antigas são encontradas.

---

## 7. Interface (frontend)

| Peça | Uso |
|---|---|
| **Blade** | Quase todas as telas são Blade puro, renderizado no servidor |
| **Flux UI** (`<flux:...>`) | Componentes prontos: menu lateral, botões, inputs, ícones (Heroicons) |
| **Tailwind CSS 4** + `resources/css/app.css` | Estilos. O projeto tem classes próprias (`app-card`, `app-button`, `app-input`, `app-badge-*`); prefira usá-las para manter o visual |
| **Livewire 4** | Só nas telas de Configurações → Perfil, Segurança e Aparência (componentes de arquivo único em `pages/settings/`) |
| **`wire:navigate`** | Os links trocam de página sem recarregar o navegador inteiro (mais rápido) |
| **`<dialog>` nativo** | Todos os diálogos (presença, devolução, WhatsApp) usam o elemento `<dialog>` do HTML com `showModal()` |

### ⚠️ Duas armadilhas do `wire:navigate` (já causaram bugs)
Como o documento **não é recarregado** ao navegar:

1. **Scripts da página rodam de novo a cada visita, sobre o mesmo documento.** Um `document.addEventListener(...)` solto vai sendo **empilhado**: na terceira visita há três tratadores. Isso já fez o WhatsApp abrir duas vezes. Proteja assim:
   ```js
   if (!window.minhaTelaRegistrada) {
       window.minhaTelaRegistrada = true;
       document.addEventListener('click', ...);
   }
   ```
2. **`DOMContentLoaded` pode já ter acontecido** quando o script roda. Inicialize também **na hora**:
   ```js
   document.addEventListener('livewire:navigated', iniciar);
   document.addEventListener('DOMContentLoaded', iniciar);
   iniciar(); // e dentro de iniciar(), evite inicializar duas vezes
   ```

### ⚠️ CSS compilado
O CSS servido é o arquivo **compilado** em `public/build`. Se você usar uma classe Tailwind que ainda não aparecia em nenhuma tela (por exemplo, uma cor nova), ela **só passa a existir depois de `npm run build`**, ou com `npm run dev` rodando enquanto desenvolve.

---

## 8. Exportações

| Exportação | Como é gerada | Limite |
|---|---|---|
| PDF da ficha (frequência e questionários) | `PdfExporter` + Dompdf + `exports/*.blade.php` com o layout `components/pdf/layout.blade.php` | Pequeno, rápido |
| PDF de alunos | Idem | **Até 100 alunos** (`ExportController::MAX_STUDENTS_PDF`). O Dompdf levou 32 s e ~390 MB para 600 alunos. |
| Planilha de alunos | CSV escrito em partes (*streaming*), com `;` e marca UTF-8 para o Excel em português | Sem limite prático: 3.000 alunos em ~1 s |

A planilha protege contra **injeção de fórmula**: um valor começando com `=`, `+`, `-` ou `@` recebe um apóstrofo na frente.

---

## 9. Auditoria

`AuditObserver` é registrado em todos os models de `AuditLog::MODEL_LABELS`: Aluno, Ficha, Avaliação diária, Resposta de questionário, Medicamento, Consulta, Exame, Treinamento, Atendimento e Usuário. Cada criação, alteração ou exclusão feita **por um model** gera uma linha em `audit_logs`. Senhas e tokens nunca são gravados.

> Não são auditados: presenças (`appointment_occurrences`), lista de espera, equipamentos e empréstimos. Também não são auditadas as atualizações em massa via query builder (`Model::query()->update(...)`). Veja [desenvolvimento.md](desenvolvimento.md#pontos-de-atenção-e-dívidas-técnicas).

---

## 10. Ambiente e infraestrutura

| Item | Como está |
|---|---|
| Containers | **Laravel Sail** (`compose.yaml`): `laravel.test` (PHP 8.5 + servidor) e `mysql` (MySQL 8.4) |
| Banco | MySQL. Os testes usam o banco `testing` (configurado em `phpunit.xml`) |
| Sessões e cache | No banco de dados (`SESSION_DRIVER=database`, `CACHE_STORE=database`) |
| Filas | Nenhuma classe usa fila; não é preciso rodar *worker* |
| E-mail | Em desenvolvimento vai para o log (`MAIL_MAILER=log`) |
| Idioma | `APP_LOCALE=pt` no `.env` (⚠️ o `.env.example` ainda traz `en`); datas exibidas em `d/m/Y` |
| Fuso horário | `UTC` (`config/app.php`). ⚠️ Depois das 21h no Brasil, o sistema já considera que é o dia seguinte; veja os pontos de atenção em [desenvolvimento.md](desenvolvimento.md#pontos-de-atenção-e-dívidas-técnicas) |

Passo a passo para rodar, testar e publicar: [desenvolvimento.md](desenvolvimento.md).
