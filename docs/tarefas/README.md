# Tarefas para agentes de código

> Gerado em 26/10/2026. Cada arquivo é um prompt completo para um agente de código (ex.: uma nova sessão do
> Claude Code aberta na raiz deste repositório). Há duas formas de usar:
>
> - **Um agente orquestrando tudo** (recomendado): `Leia docs/tarefas/00-orquestrador.md e execute.` O orquestrador
>   faz todas as perguntas no início, delega cada tarefa a um subagente, verifica e para nos pontos de aprovação.
> - **Uma sessão por tarefa:** `Leia docs/tarefas/01-deteccao-fluxo-psalm.md e execute a tarefa.` (e assim por diante).

## Ordem e dependências

| # | Tarefa | Depende de | Pode rodar em paralelo com |
|---|---|---|---|
| 01 | [Detecção por fluxo (categorias 1–6): Psalm + regras próprias](01-deteccao-fluxo-psalm.md) | — | 03, 04 |
| 02 | [Detecção estrutural (categorias 7–8): credenciais e criptografia](02-deteccao-credenciais-cripto.md) | 01 (pipeline do `Analyzer`) | 03, 04 |
| 03 | [Infraestrutura de avaliação: gabarito, execução em lote e métricas](03-avaliacao-metricas.md) | — | 01, 02, 04 |
| 04 | [Dataset e gabarito (ground truth)](04-dataset-gabarito.md) | 03 (formato do gabarito) | 01, 02 |
| 05 | [Protocolo e executor da IA](05-protocolo-ia.md) | 03 (validador e estrutura de pastas) | 01, 02, 04 |

- **01 → 02 é sequencial:** as duas mexem no `Analyzer`.
- **Agentes em paralelo** devem trabalhar em branches ou worktrees separados (`git worktree add ../tcc-03 -b tarefa-03`)
  para não sobrescreverem arquivos um do outro.
- As tarefas 02, 04 e 05 têm **decisões marcadas com ❓** que o agente deve confirmar com você antes de implementar.

## Prazo de referência (CLAUDE.md)

Experimentos na 1ª quinzena de novembro/2026 e primeira versão do artigo até meados de novembro. Para cumprir:
01, 03 e 04 nesta semana (até 01/11), 02 e 05 até 05/11, e execução dos experimentos em seguida.
