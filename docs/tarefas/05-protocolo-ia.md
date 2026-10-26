# Tarefa 05 — Protocolo e executor da IA

## Seu papel

Você é um engenheiro de ML/LLM com experiência em **avaliação reprodutível de modelos de linguagem**. Vai implementar o
lado "IA" do experimento central do TCC. A IA recebe o código dos projetos **diretamente**, sem nenhum resultado do
algoritmo estático, e responde no mesmo formato JSON do algoritmo. Depois as duas abordagens são comparadas contra o
mesmo gabarito.

**O protocolo precisa ser justo, isolado, versionado e reproduzível.** Uma banca vai perguntar exatamente como a IA foi
consultada.

## Leia antes de começar

1. `CLAUDE.md`, seções "Mudanças em relação à proposta" e "Avaliação experimental".
   A pergunta do TCC é **aberta**: a IA atual alcançou ou superou o algoritmo? Ela degrada com tamanho e complexidade?
   O protocolo **não pode favorecer nenhum resultado**.
2. `docs/formato-saida.md`: formato exigido e regra de formato inválido (até 2 novas tentativas, depois
   `"achados": []` e registro da falha).
3. `docs/escopo-vulnerabilidades.md` e `docs/metodologia-avaliacao.md`.
4. A tarefa 03 (`docs/tarefas/03-avaliacao-metricas.md`): estrutura de `experimentos/` e o **validador de saída**, que
   você deve reutilizar.

## Decisões ❓ (pergunte ao usuário ANTES de implementar o cliente da API)

Apresente cada uma com uma recomendação e as consequências. Registre as respostas em `docs/metodologia-avaliacao.md`,
seção "Protocolo da IA".

1. **Provedor e modelo(s):** identificador exato da versão, sem alias que muda com o tempo. Um modelo ou mais de um?
2. **Parâmetros:** temperatura (se o modelo permitir; recomendado 0 ou o mínimo, documentado) e limite de tokens de saída.
3. **Execuções por projeto:** recomendado 3, para medir variância (média e desvio-padrão são calculados pela tarefa 03).
4. **Projetos maiores que a janela de contexto:** pendência aberta da metodologia. Opções:
   - (a) excluir da comparação e reportar;
   - (b) dividir por arquivos com um índice global do projeto;
   - (c) usar um modelo com janela maior.

   Isso afeta diretamente a hipótese de degradação, então a escolha deve ser explícita no artigo.
5. **Numeração de linhas no código enviado:** recomendado **sim**, no formato `  12| código`. O algoritmo conhece as
   linhas exatas, e sem numeração a IA seria penalizada por contagem, não por detecção. É uma decisão metodológica e
   deve ser declarada.
6. **Tolerância de formato:** aceitar JSON dentro de bloco de código Markdown, ou exigir JSON puro? Recomendado:
   aceitar e registrar à parte.
7. **Orçamento:** gerar uma estimativa de tokens e custo (modo `--dry-run`) e aprovar antes da execução real.

## O que implementar

### 1. Prompt versionado
- Arquivos em `experimentos/ia/prompts/v1/` (mensagem de sistema e de usuário). Qualquer mudança gera `v2` etc. Nunca
  edite uma versão já usada.
- O prompt passa à IA **as mesmas regras de escopo que o algoritmo segue**, condensadas de `docs/escopo-vulnerabilidades.md`:
  - as 8 categorias com seus CWEs (lista fechada);
  - as sources (só superglobais HTTP do escopo);
  - o que não reportar (fora do escopo; sanitizer correto; whitelist reconhecida);
  - proteção parcial (reportar com severidade −1);
  - um achado por sink;
  - linha = linha do sink;
  - `origem` nas categorias 1–6.
- **Formato:** o schema exato de `docs/formato-saida.md`, com o campo `abordagem: "IA"` e a instrução de responder só
  com o JSON.
- **O prompt não pode conter:** exemplos tirados do dataset, dicas sobre os projetos nem nada vindo do algoritmo.
- Salve o hash SHA-256 de cada versão do prompt.

### 2. Montagem da entrada
- Envie **o mesmo conjunto de arquivos** que o algoritmo analisa: mesma lista de extensões e pastas ignoradas do
  `app/ZipExtractor.php`, compartilhada com a tarefa 03.
- Use ordem determinística (caminho em ordem alfabética), cabeçalho por arquivo com o caminho relativo
  (`=== arquivo: src/a.php ===`) e numeração de linhas conforme a decisão ❓5.
- Estime os tokens antes de enviar e aplique a estratégia da decisão ❓4.

### 3. Cliente e executor (`bin/run-ai`)
- **Isolamento:** coloque o cliente atrás de uma interface (ex.: `AiClientInterface`), com uma implementação do provedor
  escolhido e uma implementação **falsa** para testes. Fica num namespace de experimento (ex.: `Tcc\Evaluation\Ai`),
  que **não importa** nada de `Tcc\Analyzer`, `Tcc\Tool` ou `Tcc\Rule`. Escreva um teste que verifique isso.
- **Leitura de arquivos:** o executor só lê `experimentos/projetos/` e `experimentos/ia/prompts/`. Ele nunca lê
  `experimentos/saidas/algoritmo/`.
- **Credenciais:** a chave da API vem de variável de ambiente (`.env`, já ignorado pelo git). Nunca grave a chave em log,
  registro ou commit.
- **Retentativas e erros:**
  - Erro de rede, 429 ou 5xx: retry com backoff exponencial. **Não** conta como falha de formato.
  - Resposta fora do formato (validador da tarefa 03): até **2 novas tentativas** com o mesmo prompt. Se ainda falhar,
    grave `"achados": []` e marque a falha.
- **Execução:** idempotente (pula execuções existentes; `--force` refaz), retomável, em ordem determinística. Opções
  `--projeto`, `--modelo` e `--execucoes`.
- **Gravação:**
  - `experimentos/saidas/ia/<modelo>/<projeto>/execucao-<n>.json` (resposta validada);
  - `.../execucao-<n>.bruta.txt` (texto original);
  - um registro de metadados em `experimentos/registros/ia/`: provedor, ID exato do modelo, data ISO-8601,
    temperatura, limite de tokens, versão e hash do prompt, hash da entrada, tokens de entrada e saída, latência,
    nº de tentativas, status de formato e erro.
- **`--dry-run`:** lista projetos, tokens estimados e custo estimado, sem chamar a API. O preço vem de configuração
  informada pelo usuário; não o deixe fixo no código.

### 4. Testes (PHPUnit, no container, sem rede)
Com o cliente falso, cubra:
- resposta válida;
- JSON inválido, recuperado na 2ª tentativa;
- 3 falhas seguidas, que resultam em `achados: []` mais o registro da falha;
- JSON em bloco Markdown (conforme a decisão ❓6);
- categoria fora do escopo, que é preservada para a tabela "fora do escopo";
- 429 seguido de sucesso;
- idempotência;
- o teste de isolamento.

## Restrições

- **Não execute a IA de verdade** sobre o dataset sem a aprovação explícita do usuário e o orçamento aprovado (decisão ❓7).
- **Não altere o gabarito nem o formato de saída.**
- **Convenções:** código em inglês e PSR-12; comentários, docs e prompt da IA em português (o mesmo idioma dos campos do formato).
- **Commit:** não faça commit sem o usuário pedir.

## Critérios de aceite

1. As decisões ❓ estão respondidas e registradas em `docs/metodologia-avaliacao.md` (seção "Protocolo da IA"), e as
   pendências "Protocolo da IA" e "Como enviar projetos que excedem a janela de contexto" estão resolvidas.
2. `docker compose exec -T app vendor/bin/phpunit` passa, sem acesso à rede.
3. `php bin/run-ai --dry-run` lista todos os projetos com tokens e custo estimados.
4. Uma execução real **num único projeto pequeno**, autorizada pelo usuário, gera a resposta validada, o texto bruto e
   o registro de metadados, e `bin/evaluate` (tarefa 03) consegue lê-la.

## Relatório final

Inclua: o protocolo final (pronto para virar a seção de metodologia do artigo), as decisões com as respostas do
usuário, os arquivos, a saída dos testes, a estimativa de custo e os riscos.
