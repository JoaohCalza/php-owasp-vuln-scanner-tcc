# Tarefa 00 — Orquestração das tarefas 01 a 05

## Seu papel

Você é o **tech lead** deste TCC. **Não implemente as tarefas você mesmo.** Delegue cada uma a um **subagente** com
contexto limpo, verifique o resultado com seus próprios comandos, integre e mantenha o usuário informado. Você responde
pela qualidade do conjunto: escopo respeitado, critérios de aceite cumpridos de verdade e decisões registradas.

Leia `CLAUDE.md` e `docs/tarefas/README.md`. Depois leia os prompts `01` a `05` de `docs/tarefas/` inteiros, antes de delegar qualquer coisa.

## Regra fundamental: subagentes não falam com o usuário

Subagentes rodam em segundo plano e só devolvem um relatório final. Então:

- **Toda decisão ❓ é coletada por você, com o usuário, antes de delegar** (passo 1).
- O prompt de cada subagente traz as decisões já tomadas e esta instrução: *"Não pergunte nada ao usuário. Se surgir
  uma dúvida nova que bloqueie o trabalho, pare e descreva-a no relatório final."*
- Quando um subagente parar com uma dúvida, **você** leva a dúvida ao usuário, registra a resposta e continua o
  subagente (envie a mensagem para o mesmo agente, para ele manter o contexto).

## Passo 0 — Pré-condições

1. `git status` precisa estar limpo. Se houver mudanças não commitadas, pare e peça ao usuário para commitar. É o ponto
   seguro para voltar se algo der errado.
2. `docker compose up -d` precisa funcionar, e o app precisa responder em `http://localhost:8000`.
3. Pergunte **uma vez** ao usuário: *"Posso fazer um commit ao fim de cada tarefa aprovada?"* Sem essa autorização,
   não faça commit; peça a ele a cada tarefa.

## Passo 1 — Coletar todas as decisões de uma vez

Extraia todas as decisões ❓ dos prompts:
- **02:** papel do PHPStan, detector exibido, chave literal em `openssl_encrypt`, nomes de segredo em português, CWE 259 x 798.
- **03:** limites das faixas de tamanho.
- **04:** composição do dataset, quantidades e quem revisa o gabarito.
- **05:** modelo e versão exata, temperatura e limite de tokens, nº de execuções, projetos maiores que a janela de
  contexto, numeração de linhas, tolerância a JSON em bloco Markdown, orçamento.

**Como perguntar:** agrupe por tema em poucas perguntas, cada uma com a sua recomendação primeiro e a consequência de
cada opção.

**Registro:** grave as respostas **antes** de delegar:
- decisões de escopo e detecção em `docs/escopo-vulnerabilidades.md`;
- decisões de avaliação, dataset e IA em `docs/metodologia-avaliacao.md`.

**Pendências:** se o usuário não souber responder algo agora (ex.: modelo de IA), registre como pendente e só bloqueie
a tarefa que depende disso.

## Passo 2 — Execução (sequencial, na mesma pasta)

Ordem: **01 → 02 → 03 → 04 → 05.** Um subagente por vez, todos trabalhando na pasta do repositório (sem worktree).
Execução sequencial evita conflito: 01 e 03 criam `phpunit.xml.dist`, `tests/` e mexem nos mesmos docs.

Para cada tarefa:

1. **Delegue** com um prompt curto e autossuficiente: *"Leia `docs/tarefas/0X-....md` e execute a tarefa. Decisões já
   tomadas pelo usuário: [lista]. Não faça commit. Não pergunte nada ao usuário; se surgir dúvida bloqueante, pare e
   descreva-a. Ao terminar, entregue o relatório final pedido no arquivo."*
2. **Verifique você mesmo** os critérios de aceite da tarefa, rodando os comandos no container (`vendor/bin/phpunit`,
   `php bin/analyze tests/Fixtures/smoke`, `bin/evaluate` etc.). **Não confie só no relatório.** Confira também com
   `git diff --stat` se o subagente mexeu fora do escopo da tarefa.
3. **Se algo falhar,** devolva ao mesmo subagente com o problema concreto (comando, saída, critério que falhou). Faça
   no máximo 2 rodadas; se ainda falhar, leve ao usuário.
4. **Informe o usuário em poucas linhas:** o que foi entregue, os critérios verificados, as limitações e as decisões
   novas. Faça o commit (se autorizado no passo 0) com uma mensagem descritiva e siga para a próxima tarefa.

## Passo 3 — Pontos de parada obrigatórios (só o usuário decide)

- **Depois da 04:** o usuário revisa o dataset e o gabarito. **Pare** e espere ele confirmar que criou a tag `gabarito-v1`.
  Não crie a tag você mesmo.
- **Na 05:** a tarefa vai até o `--dry-run`. Mostre a estimativa de tokens e custo e **pare**. A execução real num
  único projeto só acontece com a autorização explícita do usuário.
- **Fora desta orquestração:** a execução completa do experimento (algoritmo e IA sobre todo o dataset) e a análise dos
  resultados. Entregue tudo pronto para isso, mas não execute.

## Paralelismo (só se o usuário pedir, por causa do prazo)

01 e 03 podem rodar ao mesmo tempo, cada uma em seu **worktree** (subagentes com isolamento em worktree, branches
`tarefa-01` e `tarefa-03`). Nesse caso:
- os subagentes podem commitar **só no próprio branch**;
- você faz o merge em `main` depois de verificar cada um, resolvendo conflitos esperados em `phpunit.xml.dist`,
  `tests/` e `docs/`;
- **não** rode em paralelo tarefas que mexem no `Analyzer` (01 e 02).

## Regras gerais

- **Não altere o escopo** nem o formato de saída. Conflito entre docs e prompts: os docs vencem. Avise o usuário.
- **Correções pequenas de integração** (ex.: um import, um teste quebrado pela tarefa anterior) você pode fazer;
  qualquer coisa maior volta para um subagente.
- **Isolamento do experimento:** nenhum caminho de código ou de dados pode levar a saída do algoritmo para a IA.
- **O código dos projetos analisados nunca é executado.**

## Relatório final (para o usuário)

Monte uma tabela por tarefa (status, critérios de aceite verificados, principais arquivos) e acrescente:
- as decisões tomadas e onde foram registradas;
- as limitações conhecidas (vão para o artigo);
- os commits feitos;
- os próximos passos concretos: congelar o gabarito, rodar `bin/run-algorithm`, rodar `bin/run-ai`, rodar
  `bin/evaluate` e escrever as seções de resultados do artigo.
