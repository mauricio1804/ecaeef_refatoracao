# Casos de uso

Um **caso de uso** descreve algo que uma pessoa faz no sistema para alcançar um objetivo ("registrar a presença de um aluno", "emprestar um equipamento"). Este documento lista quem usa o sistema (os **atores**), o que cada um pode fazer (o **diagrama**) e como cada caso funciona passo a passo (as **especificações**).

## Atores

| Ator | Quem é | Como entra no sistema |
|---|---|---|
| **Visitante** | Qualquer pessoa ainda não autenticada | Só vê as telas de login e de recuperação de senha |
| **Professor** | Professor ou estagiário da clínica (`role = teacher`) | Conta criada por um administrador |
| **Administrador** | Coordenação (`role = admin`) | **Herda tudo do Professor** e tem funções extras de gestão |
| **WhatsApp** | Sistema externo | Recebe a mensagem pronta quando alguém da lista de espera é contatado |
| **Serviço de e-mail** | Sistema externo | Envia o link de redefinição de senha |

> Não existe cadastro público: só um administrador cria contas. Contas **desativadas** não conseguem entrar.

---

## Diagrama geral


```mermaid
%% arquivo: casos-de-uso
flowchart LR
    Visitante(["👤 Visitante"])
    Professor(["👤 Professor"])
    Admin(["👤 Administrador"])
    WhatsApp[["WhatsApp"]]
    Email[["Serviço de e-mail"]]

    Admin -. herda .-> Professor

    subgraph SIS["Sistema eCAEEF"]
        direction LR

        subgraph ACESSO["Acesso"]
            UC01(["UC01 Entrar no sistema"])
            UC02(["UC02 Recuperar senha"])
            UC03(["UC03 Gerenciar perfil e senha"])
        end

        subgraph ALUNOS["Alunos"]
            UC04(["UC04 Cadastrar e editar aluno"])
            UC05(["UC05 Buscar alunos"])
            UC06(["UC06 Desativar alunos"])
            UC07(["UC07 Exportar alunos: planilha ou PDF"])
        end

        subgraph FICHA["Ficha do aluno"]
            UC08(["UC08 Abrir ficha"])
            UC09(["UC09 Registrar avaliação diária"])
            UC10(["UC10 Gerenciar treinamentos"])
            UC11(["UC11 Preencher questionários"])
            UC12(["UC12 Registrar medicamentos, consultas e exames"])
            UC13(["UC13 Consultar frequência"])
            UC14(["UC14 Exportar PDF da ficha"])
        end

        subgraph AGENDA["Calendário"]
            UC15(["UC15 Agendar atendimento recorrente"])
            UC16(["UC16 Registrar presença ou falta"])
            UC17(["UC17 Registrar falta justificada"])
            UC18(["UC18 Reagendar atendimento"])
            UC19(["UC19 Desfazer marcação"])
            UC20(["UC20 Excluir recorrência"])
            UC21(["UC21 Filtrar por professor"])
        end

        subgraph ESPERA["Lista de espera"]
            UC22(["UC22 Gerenciar lista de espera"])
            UC23(["UC23 Contatar pelo WhatsApp"])
            UC24(["UC24 Marcar como contatado"])
        end

        subgraph ESTOQUE["Estoque"]
            UC25(["UC25 Gerenciar equipamentos"])
            UC26(["UC26 Registrar empréstimo"])
            UC27(["UC27 Confirmar devolução"])
            UC28(["UC28 Consultar histórico de empréstimos"])
        end

        subgraph GESTAO["Gestão - só administradores"]
            UC29(["UC29 Cadastrar professor"])
            UC30(["UC30 Alterar perfil de uma conta"])
            UC31(["UC31 Desativar ou reativar conta"])
            UC32(["UC32 Transferir aluno de professor"])
            UC33(["UC33 Consultar auditoria"])
        end
    end

    Visitante --- UC01
    Visitante --- UC02
    UC02 --- Email

    Professor --- UC03
    Professor --- ALUNOS
    Professor --- FICHA
    Professor --- AGENDA
    Professor --- ESPERA
    Professor --- ESTOQUE

    Admin --- GESTAO

    UC17 -. «extend» .-> UC18
    UC23 -. «include» .-> UC24
    UC08 -. «include» .-> UC09
    UC23 --- WhatsApp
```

**Como ler:**
- Uma linha entre um ator e um **grupo** significa que o ator realiza todos os casos de uso do grupo.
- O Administrador **herda** o Professor: ele faz tudo o que o professor faz e, além disso, os casos do grupo "Gestão".
- **«extend»**: o caso pode acrescentar um comportamento opcional a outro. Ao registrar uma falta justificada (UC17), o usuário *pode* reagendar (UC18).
- **«include»**: um caso sempre executa o outro. Contatar pelo WhatsApp (UC23) sempre marca a pessoa como contatada (UC24). Os registros da ficha (como UC09) acontecem sempre dentro de uma ficha aberta (UC08).

---

## Especificações

Cada especificação traz o **ator**, a **pré-condição** (o que precisa ser verdade antes), o **fluxo principal** (o caminho normal), os **fluxos alternativos** (desvios e erros) e as **regras** aplicadas. As regras de validação completas estão em [regras-de-negocio.md](regras-de-negocio.md).

### Acesso

#### UC01 · Entrar no sistema
- **Ator:** Visitante
- **Fluxo principal:** informa e-mail e senha → o sistema confere → abre a tela inicial.
- **Alternativos:**
  - E-mail ou senha errados: "Estas credenciais não correspondem aos nossos registros." A mensagem é a mesma para conta existente ou inexistente, para não revelar quem tem conta.
  - **Conta desativada** com a senha certa: "Esta conta foi desativada. Procure um administrador da clínica."
  - Mais de 5 tentativas por minuto: o login é bloqueado temporariamente.
- **Onde:** `FortifyServiceProvider` (`Fortify::authenticateUsing`).

#### UC02 · Recuperar senha
- **Ator:** Visitante · **Sistema externo:** e-mail
- **Fluxo:** informa o e-mail → recebe um link → define a nova senha.
- **Observação:** em desenvolvimento, o e-mail não é enviado; ele vai para o log (`MAIL_MAILER=log`, em `storage/logs/laravel.log`).

#### UC03 · Gerenciar perfil e senha
- **Ator:** Professor
- **Fluxo:** Configurações → Perfil (nome e e-mail), Segurança (troca de senha, que exige a senha atual) e Aparência (tema claro ou escuro).

### Alunos

#### UC04 · Cadastrar e editar aluno
- **Ator:** Professor
- **Fluxo:** Alunos → Novo aluno → preenche identificação, perfil, endereço (opcional) e contato de emergência (opcional) → salva.
- **Regras principais:** CPF válido e único (ignora pontos e traço); idade mínima de **15 anos**; nome só com letras; contato de emergência completo (nome e telefone) e com telefone diferente do aluno. Sexo, aposentado, estado civil (inclui "Outro"), escolaridade e renda vêm de tabelas de domínio. Endereço opcional com complemento.
- **Na tela:** CPF e telefones com máscara, e e-mail com exemplo (`nome@exemplo.com`). Tudo é validado de novo no servidor.

#### UC05 · Buscar alunos
- Busca por nome, CPF, e-mail ou telefone. A mesma busca filtra as exportações (UC07).

#### UC06 · Desativar alunos
- **Fluxo:** marca um ou mais alunos na lista → "Desativar".
- **Efeito:** `is_active = false` e exclusão "suave" (o aluno some das listas, mas os dados ficam no banco).

#### UC07 · Exportar alunos
- **Planilha (Excel):** todos os alunos da lista (respeitando a busca), num arquivo CSV que abre direto no Excel. Rápida mesmo com milhares de alunos.
- **PDF:** até **100 alunos**. Acima disso, o sistema recusa e sugere a busca ou a planilha, porque o PDF fica pesado demais para o servidor.

### Ficha do aluno

#### UC08 · Abrir ficha
- **Ator:** Professor (qualquer professor abre a ficha de qualquer aluno).
- **Fluxo:** Alunos → botão "Ficha".
  - Se o aluno ainda não tem ficha, ela é criada e **quem abriu vira o professor responsável**.
  - Se já tem, ela só é aberta, e **o responsável não muda**. Só o administrador transfere (UC32).
- **Abas da ficha:** Avaliações diárias, Treinamentos e Frequência, além dos atalhos para Avaliações (questionários e registros clínicos).

#### UC09 · Registrar avaliação diária
- PSE (escala de Borg CR-10, de 0 a 10), pressão sistólica e diastólica, FC máxima e de repouso, e comentário.
- **Regras:** a pressão sistólica tem que ser maior que a diastólica, e a FC máxima não pode ser menor que a de repouso.

#### UC10 · Gerenciar treinamentos
- Período (início e previsão de término) e lista de exercícios (séries, intensidade, repetições e intervalo em segundos).
- **Regras:** o término não pode ser anterior ao início, e o início não pode ser anterior ao nascimento do aluno. Limites: até 100 séries, intensidade até 100, até 1000 repetições e intervalo de até 3600 s.

#### UC11 · Preencher questionários
- **Anamnese:** perguntas condicionais. "Se sim, …" só aparece e só é gravada quando a pergunta principal é "Sim". Por exemplo, "Fuma?" = Sim mostra "quantidade por dia" e "há quanto tempo fuma"; "Já fumou?" = Sim mostra "por quantos anos" e "parou há quantos anos".
- **Avaliação Funcional:** cerca de 46 medidas com faixas fisiológicas (por exemplo, saturação de 50 a 100%, PAS > PAD).
- **Perfil Bioquímico:** pares data e valor por exame. Os dois são exigidos juntos, a data não pode estar no futuro e o valor tem que ser numérico (aceita vírgula).

#### UC12 · Registrar medicamentos, consultas e exames
- Cada um tem uma lista com cadastro e edição. As datas não podem estar no futuro nem ser anteriores ao nascimento do aluno.

#### UC13 · Consultar frequência
- A aba Frequência da ficha mostra os totais (presenças, faltas e faltas justificadas), a taxa de presença e a lista de ocorrências, com a justificativa e o reagendamento quando houver. Pode ser filtrada por período.

#### UC14 · Exportar PDF da ficha
- PDF da frequência e de cada questionário.

### Calendário

#### UC15 · Agendar atendimento recorrente
- **Ator:** Professor
- **Fluxo:** Calendário → clica num dia (ou em "Novo atendimento") → escolhe o aluno, o dia da semana, o horário, a data final, a categoria e a observação → salva.
- **Como funciona:** o sistema grava **uma regra** ("toda quarta às 8h até 30/12"), não um registro por dia. O primeiro atendimento é o próximo dia da semana escolhido. Detalhes em [funcionamento.md](funcionamento.md#calendário).
- **Regras:** a data final não pode ser anterior a hoje e precisa incluir ao menos um atendimento. O aluno precisa estar ativo.

#### UC16 · Registrar presença ou falta
- **Fluxo:** clica no atendimento → escolhe Presente ou Falta → salva.
- **Regra:** só do dia do atendimento em diante. Em data futura, essas opções ficam desabilitadas.

#### UC17 · Registrar falta justificada
- Pode ser registrada **inclusive com antecedência**, quando o aluno avisa. A observação é opcional (até 1000 caracteres).

#### UC18 · Reagendar atendimento (estende UC17)
- Ao marcar a falta justificada, "Reagendar atendimento" permite escolher **qualquer data e horário**. O sistema cria um **atendimento avulso de reposição**.
- **Regras:**
  - A reposição tem que estar no futuro e não pode coincidir com outro atendimento do aluno.
  - Salvar de novo **move** a reposição em vez de criar outra.
  - Desmarcar "reagendar" apaga a reposição, a menos que ela já tenha presença registrada.

#### UC19 · Desfazer marcação
- Volta o dia para "Agendado" e apaga a reposição pendente, se houver. Vale para qualquer data.

#### UC20 · Excluir recorrência
- Apaga a regra inteira, com todos os dias dela, e as reposições pendentes.

#### UC21 · Filtrar por professor
- "Todos os professores" (padrão), "Meus alunos" ou um professor específico. A escolha fica guardada durante a sessão. As devoluções de equipamento aparecem sempre.

### Lista de espera

#### UC22 · Gerenciar lista de espera
- Cadastro de interessados com nome, prioridade (menor aparece primeiro), telefone (**único** na lista), outro contato e observação. As abas são "Não contatados" e "Contatados".

#### UC23 · Contatar pelo WhatsApp (inclui UC24)
- **Fluxo:** botão WhatsApp → se a pessoa tiver outro contato, escolhe qual número usar → abre uma nova aba do WhatsApp com a mensagem pronta → a pessoa passa para "Contatados".
- **Regra:** o número precisa ser um celular ou fixo brasileiro válido.

#### UC24 · Marcar como contatado
- Em lote: seleciona várias pessoas na aba "Não contatados" e clica em "Contatar".

### Estoque

#### UC25 · Gerenciar equipamentos
- **Cadastrar:** nome, descrição, patrimônio (único) e quantidade.
- **Editar:** a quantidade pode aumentar à vontade, mas **não pode ficar abaixo das unidades emprestadas** no momento.
- **Excluir:** bloqueado enquanto houver unidades emprestadas sem devolução. Os empréstimos antigos continuam mostrando o equipamento excluído.

#### UC26 · Registrar empréstimo
- **Fluxo:** Novo empréstimo → responsável (nome, CPF e telefone), data do empréstimo, devolução prevista e equipamentos com quantidades → salva.
- **Regras:**
  - A data do empréstimo vai de 2000 até hoje, e a devolução tem que ser depois do empréstimo.
  - A quantidade não pode passar do disponível. A verificação trava o registro, para dois usuários não emprestarem a mesma última unidade.
  - O responsável é reaproveitado pelo CPF.

#### UC27 · Confirmar devolução
- Pela tela de **Empréstimos** (aba Em aberto) **ou pelo Calendário** (cartão azul-bebê no dia da devolução prevista). Devolve todos os itens e libera o estoque.

#### UC28 · Consultar histórico de empréstimos
- Aba **Histórico**: os empréstimos devolvidos, com "No prazo" ou "Com atraso" e quem registrou. A busca aceita responsável, CPF, equipamento ou patrimônio.

### Gestão (somente administradores)

#### UC29 · Cadastrar professor
- Configurações → Professores. Os dados são validados como os de aluno; o professor precisa ter **pelo menos 18 anos**. Escolhe-se o perfil (Professor ou Administrador).

#### UC30 · Alterar perfil de uma conta
- Professor ⇄ Administrador. **Ninguém altera o próprio perfil**, o que impede que a clínica fique sem administrador.

#### UC31 · Desativar ou reativar conta
- A conta desativada não entra mais, e quem estiver logado é desconectado na próxima ação. Nada é apagado, e os alunos continuam vinculados até serem transferidos. Ninguém desativa a própria conta.

#### UC32 · Transferir aluno de professor
- Configurações → Admin: troca o professor responsável pela ficha. Só aparecem professores ativos.

#### UC33 · Consultar auditoria
- Configurações → Auditoria: quem criou, alterou ou excluiu cada registro, quando e de onde, com filtros por tipo e evento. Veja em [funcionamento.md](funcionamento.md#auditoria) o que é e o que não é auditado.
