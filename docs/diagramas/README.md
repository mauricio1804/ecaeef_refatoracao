# Diagramas

| Arquivo | O que é |
|---|---|
| `banco-de-dados.mmd` | Diagrama entidade-relacionamento **atual**, com todas as tabelas e colunas (Mermaid; o GitHub desenha) |
| `gerar.sh` | Gera `.svg` e `.png` de todos os diagramas: os blocos Mermaid marcados com `%% arquivo: <nome>` nos `.md` de `docs/` e os `.mmd` desta pasta |
| `banco-dbeaver-2026-10-27-desatualizado.png` | Diagrama do banco exportado do DBeaver em 27/10/2026. **Desatualizado**: não tem `deactivated_at`, `note` nem `rescheduled_appointment_id`. Mantido só como histórico. |

Depois de rodar `./gerar.sh`, aparecem aqui:

| Imagem | Origem |
|---|---|
| `classes-ficha` | [diagrama-de-classes.md §1.1](../diagrama-de-classes.md#11-pessoas-ficha-e-registros-clínicos) |
| `classes-questionarios-agenda` | [diagrama-de-classes.md §1.2](../diagrama-de-classes.md#12-questionários-agenda-e-auditoria) |
| `classes-estoque` | [diagrama-de-classes.md §1.3](../diagrama-de-classes.md#13-estoque-e-lista-de-espera) |
| `classes-aplicacao` | [diagrama-de-classes.md §2](../diagrama-de-classes.md#2-aplicação-quem-chama-quem) |
| `casos-de-uso` | [casos-de-uso.md](../casos-de-uso.md#diagrama-geral) |
| `banco-de-dados` | `banco-de-dados.mmd` |

> O script usa o pacote `@mermaid-js/mermaid-cli`, baixado pelo `npx` na primeira execução, e um Chromium ou Chrome instalado.
