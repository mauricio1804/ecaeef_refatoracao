# Documentação do eCAEEF

> **Comece por aqui.** Este é o ponto de entrada para quem vai usar, manter ou evoluir o sistema.

## O que é o sistema

A **Clínica e Academia Escola de Educação Física (CAEEF)** da UNICENTRO atende pacientes do SUS encaminhados para programas de exercício físico voltados ao tratamento e à promoção da saúde. O atendimento é conduzido por professores e alunos do Departamento de Educação Física (DEDUF).

O **eCAEEF** é o sistema web da clínica, desenvolvido no programa de extensão **Fábrica de Software**. Ele substitui as planilhas e os papéis por um lugar único para:

| Módulo | Para quê |
|---|---|
| **Alunos** | Cadastro dos pacientes atendidos (no sistema, chamados de "alunos") |
| **Ficha** | O prontuário de cada aluno: avaliações diárias, treinos, anamnese, avaliação funcional, perfil bioquímico, medicamentos, consultas, exames e frequência |
| **Calendário** | Atendimentos semanais recorrentes, presença, falta, falta justificada e reagendamento |
| **Lista de espera** | Interessados aguardando vaga, com contato direto pelo WhatsApp |
| **Estoque** | Equipamentos, empréstimos, devoluções e histórico |
| **Gestão** | Contas de professores e administradores, transferência de alunos e auditoria |
| **Exportações** | PDFs da ficha e planilha ou PDF dos alunos |

## Tecnologias

| Camada | Tecnologia | Versão |
|---|---|---|
| Linguagem | PHP | 8.3+ (o container usa 8.5) |
| Framework | Laravel | 13 |
| Autenticação | Laravel Fortify | 1.36 |
| Telas | Blade + Flux UI + Livewire | Flux 2.13, Livewire 4.2 |
| Estilo | Tailwind CSS (compilado com Vite) | 4 |
| Banco de dados | MySQL | 8.4 |
| PDF | Dompdf | 3.1 |
| Ambiente | Docker com Laravel Sail | — |
| Testes | PHPUnit | — |

## Mapa da documentação

Leia nesta ordem se você está chegando agora:

| # | Documento | O que você encontra |
|---|---|---|
| 1 | [**desenvolvimento.md**](desenvolvimento.md) | Como **rodar** o projeto, testar, publicar, as armadilhas conhecidas e as **dívidas técnicas** |
| 2 | [**arquitetura.md**](arquitetura.md) | Como o código está **organizado** e o caminho de uma requisição |
| 3 | [**funcionamento.md**](funcionamento.md) | Como **cada módulo funciona por dentro**, de forma didática |
| 4 | [**casos-de-uso.md**](casos-de-uso.md) | **Diagrama de casos de uso** e o passo a passo de cada funcionalidade |
| 5 | [**diagrama-de-classes.md**](diagrama-de-classes.md) | **Diagramas de classes** do domínio e da aplicação |
| 6 | [**banco-de-dados.md**](banco-de-dados.md) | Todas as **tabelas**, colunas, convenções e receitas de consulta |
| 7 | [**regras-de-negocio.md**](regras-de-negocio.md) | Catálogo de **validações** e regras de coerência |
| 8 | [**historico-de-alteracoes.md**](historico-de-alteracoes.md) | O que mudou em cada etapa de ajustes e o que fazer ao publicar |

Os diagramas são escritos em Mermaid (o GitHub e o VS Code os desenham); as fontes e as imagens geradas ficam em [`diagramas/`](diagramas/).

## Glossário

| Termo | Significado no sistema |
|---|---|
| **Aluno** | O paciente atendido pela clínica (tabela `students`). Não é o estudante de Educação Física. |
| **Professor** | Usuário com perfil `teacher`: professor ou estagiário que atende os alunos |
| **Administrador** | Usuário com perfil `admin`: faz tudo o que o professor faz e ainda gerencia contas, transfere alunos e vê a auditoria |
| **Ficha** (`sheets`) | O prontuário. Liga **um aluno** a **um professor responsável**, e quase todo dado clínico pertence a ela. |
| **Professor responsável** | Quem abriu a ficha pela primeira vez ou recebeu o aluno numa transferência. Qualquer professor pode preencher a ficha; o responsável é uma referência. |
| **Atendimento** (`appointments`) | Uma **regra de recorrência**: "toda quarta às 8h, até 30/12". Também pode ser um atendimento avulso (a reposição). |
| **Ocorrência** (`appointment_occurrences`) | O que aconteceu num dia específico de um atendimento: presente, falta ou falta justificada. Sem ocorrência, o dia está só "Agendado". |
| **Reposição** | Atendimento avulso criado ao reagendar uma falta justificada |
| **PSE** | Percepção Subjetiva de Esforço, na escala de Borg CR-10 (0 a 10) |
| **Anamnese** | Questionário inicial de saúde (hábitos, quedas, dores, objetivos) |
| **Responsável pelo empréstimo** (`loanees`) | A pessoa que levou o equipamento; não precisa ser aluno |
| **Disponível** (estoque) | Estoque total menos as unidades emprestadas e as reservadas para turmas. É calculado, nunca guardado. |
| **Desativar** | Bloquear sem apagar. Vale para alunos (somem das listas) e contas (não entram mais). |
| **Soft delete** | Exclusão "suave": o registro ganha uma data em `deleted_at` e some das telas, mas continua no banco |
| ***Flash*** | Mensagem que aparece uma única vez, depois de um redirecionamento ("Aluno criado com sucesso") |

## Acesso inicial (desenvolvimento)

Depois de `migrate --seed`: **`test@example.com` / `password`** (administrador). Essa conta só é criada em desenvolvimento (`APP_ENV=local`). No servidor, crie o administrador com `php artisan caeef:criar-admin` (veja [desenvolvimento.md §6](desenvolvimento.md#6-publicação-deploy)).
