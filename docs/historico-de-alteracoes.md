# Histórico de alterações

Registro das etapas de ajustes feitas no sistema: o que foi pedido, o que mudou, o que precisa ser feito ao publicar e como foi verificado. A entrada mais recente fica no topo.

---

## 08/12/2026 · Publicação atrás do proxy da Unicentro

### O que foi pedido

Adaptar a publicação ao servidor da Fábrica de Software: domínio `ecaeef.fabsoft.unicentro.br`, HTTPS feito pelo proxy da universidade e e-mail `atendimentoecaeef@gmail.com`.

### O que mudou

| Ponto | Antes | Agora |
|---|---|---|
| Proxy | O Laravel não confiava em nenhum proxy. Atrás do proxy, geraria links `http://` (CSS e JS bloqueados pelo navegador) e o log de auditoria gravaria o IP do gateway para todo mundo | Nova configuração `TRUSTED_PROXIES` (`config/app.php`). Com ela, o IP real e o protocolo vêm dos cabeçalhos `X-Forwarded-*`; com `APP_URL` em `https://`, todos os links saem em HTTPS. Vazio (padrão), nada muda no ambiente local |
| Mensagens de senha | `lang/pt/validation.php` não tinha as regras de senha: aparecia `validation.password.symbols` no cadastro do admin, na troca de senha e no "Esqueci minha senha" | As cinco regras traduzidas (letra, maiúscula/minúscula, número, símbolo, senha vazada). Teste: `tests/Feature/PasswordRuleMessagesTest.php` |
| `deploy.sh` como root | Arquivos criados no deploy (logs, caches, views) ficavam do root e o site não conseguia regravá-los | No final (e se falhar), devolve `storage/` e `bootstrap/cache/` ao `www-data` (`WEB_USER` muda o usuário). O aviso "storage link already exists" deixou de aparecer |
| `.env.production.example` | Endereço e e-mail em branco | `APP_URL`, `TRUSTED_PROXIES` e Gmail (`smtp.gmail.com`, porta 587, conta do sistema) já preenchidos; falta só a senha de app |

### Ao publicar

Siga o guia de publicação; confira no `access.log` do Nginx se o IP de quem repassa as visitas é mesmo `192.168.100.1`.

### Como foi verificado

- Teste novo: `tests/Feature/TrustedProxyTest.php` (IP real e HTTPS atrás do proxy, cabeçalhos ignorados de endereço não confiável, ambiente local sem mudança).
- Suíte completa no Sail: 235 testes passando.

---

## 08/12/2026 · Preparação para a publicação

### O que foi pedido

Revisar os pontos críticos antes de subir o sistema para o servidor e corrigir o que foi encontrado.

### O que mudou

| Ponto | Antes | Agora |
|---|---|---|
| Administrador padrão | `db:seed` criava `test@example.com` / `password` como **admin** em qualquer ambiente | A conta de teste só é criada com `APP_ENV` `local` ou `testing`. No servidor, o primeiro admin é criado com `php artisan caeef:criar-admin` (`app/Console/Commands/CreateAdmin.php`), que usa as mesmas validações da tela de professores |
| "Excluir conta" (Configurações → Perfil) | Apagava o usuário. Para quem tinha fichas ou empréstimos, dava erro depois do logout; o último admin podia se apagar | Opção removida. Contas são **desativadas** por um administrador, como já era o padrão do sistema |
| Dependências PHP | `composer audit`: 81 alertas em 13 pacotes (Laravel, Livewire, Symfony, Guzzle, CommonMark...) | Pacotes atualizados dentro das versões permitidas (Laravel 13.0 → 13.46, Livewire 4.2 → 4.4). `composer audit` sem alertas |
| Dependências npm | `npm audit`: 13 vulnerabilidades | `npm audit fix` (sem `--force`): 0 vulnerabilidades |
| `.env` de produção | Só havia o modelo de desenvolvimento | Novo `.env.production.example` (debug desligado, cookie seguro, sessão criptografada, log diário, SMTP) |
| `deploy.sh` | Não gerava o CSS/JS nem os caches e fazia `git pull` sem branch definida | Confere o `.env`, faz backup do banco antes das migrations, gera o build, recria os caches e, se algo falhar, mantém o sistema em manutenção |

### Ao publicar

Siga [desenvolvimento.md §6](desenvolvimento.md#6-publicação-deploy).

### Como foi verificado

- Testes novos: `tests/Feature/CreateAdminCommandTest.php` (comando de admin e seeder por ambiente) e `ProfileUpdateTest::test_profile_page_does_not_offer_account_deletion`.
- Suíte completa no Sail, depois das atualizações.

---

## 24/11/2026 · Ajustes no cadastro de alunos

### O que foi pedido

1. Placeholder no campo de e-mail.
2. Máscara no CPF, só na tela (no banco continua só com números).
3. Máscara no telefone.
4. Opção "Outro" no estado civil.
5. Normalizar sexo, aposentado, estado civil, escolaridade e renda mensal (tabelas próprias ligadas a `students`).
6. Campo "Complemento" no endereço.
7. Garantir que as validações não dependam só da tela, para que ninguém consiga gravar dados indesejados editando a página pelo "Inspecionar" ou enviando a requisição direto.

### O que mudou

#### Tela (`resources/views/students/partials/form.blade.php`, `resources/js/app.js`)

| Campo | Antes | Agora |
|---|---|---|
| E-mail | Sem dica | Placeholder `nome@exemplo.com` |
| CPF | Texto livre | Máscara `000.000.000-00` ao digitar (`data-cpf-mask`). Na edição, o CPF salvo aparece formatado. |
| Telefone do aluno e do contato de emergência | Texto livre | Máscara `(00) 0000-0000` para fixo e `(00) 00000-0000` para celular (`data-phone-mask`). O formato muda sozinho ao digitar o 11º dígito. Telefones antigos salvos sem formatação aparecem formatados na edição. |
| Estado civil | 5 opções | Nova opção **Outro** |
| Endereço | Rua, número, bairro, cidade, CEP | Novo campo **Complemento** (opcional) |
| Sexo, aposentado, estado civil, escolaridade, renda | Opções fixas no código | Opções lidas das tabelas de domínio |
| Ordem dos campos | Ocupação entre sexo e aposentado | Ocupação antes dos selects |

As máscaras são **só visuais**. O servidor valida tudo de novo, então apagar a máscara pelo navegador não muda nada.

#### Banco de dados (migration `2026_11_24_000001_normalize_student_profile_fields`)

Foram criadas 5 **tabelas de domínio**, todas com a mesma estrutura: `id`, `name` (único), `sort_order` (ordem no select) e timestamps.

| Tabela | Model | Coluna antiga em `students` (removida) | Nova chave estrangeira em `students` |
|---|---|---|---|
| `genders` | `Gender` | `gender` (texto) | `gender_id` |
| `retirement_statuses` | `RetirementStatus` | `is_retired` (boolean) | `retirement_status_id` |
| `marital_statuses` | `MaritalStatus` | `marital_status` (texto) | `marital_status_id` |
| `education_levels` | `EducationLevel` | `education_level` (texto) | `education_level_id` |
| `income_ranges` | `IncomeRange` | `social_class` (texto) | `income_range_id` |

- As chaves estrangeiras são **obrigatórias** (`NOT NULL`) e usam `ON DELETE RESTRICT`: o banco não deixa gravar um id que não existe nem apagar uma opção que algum aluno usa.
- A coluna `students.complement` (texto, opcional) foi adicionada depois de `number`.
- **Os dados existentes foram preservados.** A migration converte o texto antigo de cada aluno no id da opção correspondente. Se aparecer algum valor fora da lista padrão, ele é incluído na tabela de domínio em vez de ser perdido.
- A migration tem `down()`: o `migrate:rollback` recria as colunas de texto e devolve os valores. Isso foi testado.
- A antiga dívida técnica "`social_class` guarda renda, não classe social" deixou de existir: a coluna foi substituída por `income_range_id`.

#### Código

| Arquivo | Mudança |
|---|---|
| `app/Models/Gender.php`, `RetirementStatus.php`, `MaritalStatus.php`, `EducationLevel.php`, `IncomeRange.php` | Models novos das tabelas de domínio |
| `app/Models/Concerns/IsStudentLookup.php` | Trait comum aos 5 models: `options()` (opções na ordem de exibição), `idFor($nome)`, escopo `ordered()` e relação `students()` |
| `app/Models/Student.php` | Removidas as constantes `GENDERS`, `MARITAL_STATUSES`, `EDUCATION_LEVELS` e `INCOME_RANGES`. Novas relações `gender()`, `retirementStatus()`, `maritalStatus()`, `educationLevel()`, `incomeRange()`, o método `isRetired()` e a constante `PROFILE_RELATIONS` (para usar com `with()`). |
| `app/Http/Controllers/StudentController.php` | Envia as opções das tabelas para o formulário (`formOptions()`) |
| `app/Http/Requests/StudentRequest.php` | Valida os `*_id` com `exists` e o `complement`. Aplica `SafeText` aos textos livres. Protege a normalização de CPF e e-mail contra valores que não são texto. |
| `app/Http/Controllers/ExportController.php`, `resources/views/exports/students.blade.php` | PDF e planilha leem os nomes pelas relações. A planilha ganhou a coluna **Complemento**, e o PDF mostra o complemento no endereço. |
| `lang/pt.json` | Tradução de "Complement" |

#### Proteção no servidor contra dados adulterados

Foi feita uma auditoria enviando dados adulterados direto ao servidor, sem passar pela tela. A maior parte já era recusada. Estas três brechas foram encontradas e corrigidas:

| Brecha | Exemplo que era aceito | Correção |
|---|---|---|
| A regra de telefone só contava os dígitos | `11987654321abc`, `ligar 11912345678` | `ValidBrazilianPhone` agora só aceita dígitos, espaço, `( ) - .`. A regra é usada também em professores, lista de espera e empréstimos, então a correção vale para eles. |
| Textos livres aceitavam qualquer conteúdo | `<script>alert(1)</script>` em ocupação, rua, complemento, bairro e parentesco | Nova regra `App\Rules\SafeText`: letras com acento, números, espaço e pontuação comum. Recusa HTML, chaves, quebras de linha e outros símbolos. |
| Campo enviado como lista (`name[]=...`) | Derrubava o servidor com **erro 500** | `PersonName`, `ValidCpf`, `ValidBrazilianPhone`, `UniqueDigits` e `StudentRequest` recusam com mensagem de validação |

A tela já escapava HTML na exibição, então o `<script>` não chegava a executar. Mesmo assim, o dado indesejado ficava gravado no banco.

Essas validações fazem parte do código PHP do sistema e funcionam em qualquer ambiente onde ele for instalado, inclusive em produção. Em produção, a checagem de que o domínio do e-mail existe (DNS) também passa a valer.

### Ao publicar (ou atualizar outro ambiente)

```bash
php artisan migrate --force   # cria as 5 tabelas, converte os dados e adiciona o complemento
npm run build                 # necessário para as máscaras de CPF e telefone
```

Em desenvolvimento, use `sail artisan migrate` e `npm run build`.

> **Atenção:** a branch `equipments` e qualquer outro código que ainda use `gender`, `is_retired`, `marital_status`, `education_level` ou `social_class` do aluno precisa ser ajustado para as novas relações antes do merge.

### Como incluir ou renomear uma opção daqui para frente

Basta inserir ou alterar a linha na tabela de domínio. O ideal é fazer isso numa migration, para todos os ambientes ficarem iguais. Os alunos apontam para o **id**, então renomear uma opção não quebra nenhum cadastro, e o formulário e a validação passam a usar a mudança sozinhos.

```php
DB::table('marital_statuses')->insert(['name' => 'Separado(a)', 'sort_order' => 7, 'created_at' => now(), 'updated_at' => now()]);
```

### Como foi verificado

- **Testes automatizados:** 227 passando.
  - `tests/Feature/StudentEditTest.php`: máscaras, placeholder, complemento, opção "Outro", CPF gravado só com números, telefone antigo exibido formatado e ids inexistentes recusados.
  - `tests/Feature/StudentServerSideValidationTest.php` (novo): envia **41 dados adulterados** ao cadastro e à edição. Todos são recusados e nada é gravado. O teste também confere que campos de fora do formulário (`is_active`, `id`, `deleted_at`...) são ignorados e que dados legítimos com acentos e pontuação continuam passando.
  - Os demais testes que criavam alunos foram atualizados para usar os ids (`Gender::idFor('Feminino')` etc.).
- **Banco local:** a migration foi aplicada sobre os alunos existentes. Foi conferido que:
  - os valores convertidos batem com os originais;
  - as 5 chaves estrangeiras existem e são `NOT NULL`;
  - o MySQL recusa um id inexistente (erro 1452) e a exclusão de uma opção em uso (erro 1451);
  - o rollback devolve os dados.
