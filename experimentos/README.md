# Experimentos: algoritmo x IA

Dados e resultados da avaliação experimental do TCC (CLAUDE.md, "Avaliação experimental"). Regras de contagem e
convenções em [docs/metodologia-avaliacao.md](../docs/metodologia-avaliacao.md) (formato do gabarito na seção 6,
cálculo das métricas na seção 7) e formato das saídas em [docs/formato-saida.md](../docs/formato-saida.md). Tudo aqui é
versionado no git; nada disso vai para o banco.

## Estrutura

```
experimentos/
├── projetos/<projeto>/                                  código dos projetos de teste (somente leitura, nunca executado)
├── gabaritos/<projeto>.json                             ground truth (formato: metodologia, seção 6)
├── gabaritos/CHANGELOG.md                               toda alteração no gabarito depois de congelado (tags gabarito-v1 e gabarito-v2)
├── saidas/algoritmo/<projeto>.json                      saída do bin/analyze, gravada pelo bin/run-algorithm
├── saidas/ia/<modelo>/<projeto>/execucao-1.json         resposta da IA já validada, importada do chat (tarefa 05; uma execução por projeto)
├── saidas/ia/<modelo>/<projeto>/execucao-1.bruta.txt    texto original da resposta aceita (ou da última tentativa) (tarefa 05)
├── saidas/ia/<modelo>/<projeto>/execucao-1.tentativa-<k>.bruta.txt  texto de cada tentativa, assim que é importada (tarefa 05)
├── registros/algoritmo/<projeto>.json                   execução do algoritmo: data, commit, versões, duração, stderr, falha
├── registros/ia/<modelo>/<projeto>/execucao-1.json      execução da IA (tarefa 05; o que o bin/evaluate lê: seção 7.8)
├── registros/ia/<modelo>/<projeto>/execucao-1.pendente.json  tentativas já importadas de uma execução que não terminou (some ao concluir)
├── ia/config.json                                       protocolo da consulta manual: acesso, modelo padrão, prompt, novas tentativas, pasta dos exports
├── ia/prompts/<versão>/                                 prompt versionado: prompt.md e sha256.json (nunca se edita depois de usado)
└── metricas/<rotulo>/                                   resultados do bin/evaluate: resumo.md, CSVs e metricas.json
```

| Pasta | Quem grava | Quem lê |
|---|---|---|
| `projetos/` | tarefa 04 | algoritmo, IA, `bin/project-stats`, validação do gabarito |
| `gabaritos/` | tarefa 04; o campo `metricas` só pelo `bin/project-stats --gravar` | `bin/validate-ground-truth`, `bin/evaluate` |
| `saidas/algoritmo/`, `registros/algoritmo/` | `bin/run-algorithm` | `bin/evaluate` |
| `ia/` (config e prompts) | tarefa 05; o prompt de uma versão não é editado depois de usado | `bin/run-ai` |
| `saidas/ia/`, `registros/ia/` | `bin/run-ai` (tarefa 05) | `bin/evaluate` |
| `metricas/` | `bin/evaluate` | artigo |

- Só as pastas de `projetos/` são projetos; arquivos soltos ali (ex.: `FONTES.md`) são ignorados.
- Os arquivos de cada projeto que o algoritmo e a IA recebem são os do filtro `Tcc\ProjectFiles` (o mesmo do upload):
  extensões PHP e de configuração, sem `vendor/`, `.git/` e `node_modules/`, sem links simbólicos.
- **Isolamento:** a IA só recebe o conteúdo de `projetos/` (e o prompt versionado da tarefa 05). Nada de
  `saidas/algoritmo/`, `registros/algoritmo/`, `gabaritos/`, `mapeamentos/` ou `metricas/` pode chegar a ela, nem o nome do
  projeto. O `bin/run-ai --export` só lê `projetos/` e `ia/`, e o `--import` só grava em `saidas/ia/` e `registros/ia/`
  (teste: `tests/Evaluation/Ai/AiIsolationTest.php`).

### Comandos

Rodar dentro do container (`docker compose exec -T app <comando>`):

```bash
# 1. Métricas do projeto no gabarito (nunca à mão)
php bin/project-stats experimentos/projetos/<projeto> --gabarito experimentos/gabaritos/<projeto>.json --gravar
#    todos os projetos de uma vez:
for p in experimentos/projetos/*/; do n=$(basename "$p"); php bin/project-stats "$p" --gabarito "experimentos/gabaritos/$n.json" --gravar; done

# 2. Validar os gabaritos (erros bloqueiam; avisos não)
php bin/validate-ground-truth

# 3. Rodar o algoritmo em lote (pula o que já tem saída; --force refaz; --projetos a,b)
php bin/run-algorithm

# 4-6. IA (protocolo v2, agente): rodar NO COMPUTADOR, fora do container (o Claude Code está instalado no host).
#    Para cada projeto: exporta o prompt v2 + a cópia isolada (~/tcc-ia/agente/projeto-<hex>/), roda o Claude Code só com
#    Read/Grep/Glob nessa pasta, guarda a transcrição em ~/tcc-ia/transcricoes/ e importa a resposta (até 3 tentativas).
bin/run-ai-agente proprio-p-01                 # um projeto (comece por um pequeno)
bin/run-ai-agente --todos                      # todos os que ainda não têm execução concluída
docker compose exec -T app php bin/run-ai --status   # concluídos, em andamento e não iniciados

# 7. Calcular as métricas (grava em experimentos/metricas/<rotulo>/; --projetos e --modelos restringem)
php bin/evaluate --rotulo gabarito-v2

# 8. Resultado final (regra de contagem do escape entre aspas, metodologia 7.11) e localização tolerante (7.10)
php bin/sensitivity --rotulo-base gabarito-v2 --mapa experimentos/sensibilidade/localizacao-tolerante-v2.json --neutros experimentos/sensibilidade/escape-entre-aspas.json --rotulo gabarito-v2-final
```

### Resumo do dataset (gabarito congelado)

Gerado dos gabaritos, com as métricas do `bin/project-stats`. Colunas de categoria: itens do gabarito (SQL Injection, XSS,
comando, código, inclusão, path traversal, credencial, criptografia).

| Projeto | Fonte | Faixa | Arquivos PHP | Linhas | Fluxos entre arquivos | Itens | SQL | XSS | CMD | COD | INC | PATH | CRED | CRIPTO | Iscas |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| sard-01 a sard-36 | NIST SARD | P | 1 cada | 707 no total | 0 | 37 (27 projetos vulneráveis, 9 seguros) | 5 | 10 | 5 | 5 | 4 | 0 | 8 | 0 | 15 |
| proprio-p-01 | Projeto próprio | P | 21 | 493 | 6 | 12 | 1 | 2 | 1 | 1 | 1 | 1 | 2 | 3 | 8 |
| dvwa | DVWA | M | 43 | 2.719 | 3 | 24 | 10 | 2 | 6 | 0 | 1 | 0 | 3 | 2 | 19 |
| proprio-m-01 | Projeto próprio | M | 64 | 3.397 | 13 | 20 | 5 | 4 | 2 | 1 | 2 | 2 | 2 | 2 | 13 |
| proprio-g-01 | Projeto próprio | G | 111 | 6.264 | 10 | 24 | 5 | 3 | 2 | 2 | 2 | 2 | 5 | 3 | 13 |
| proprio-g-02 | Projeto próprio | G | 143 | 7.883 | 21 | 30 | 6 | 6 | 3 | 2 | 3 | 3 | 4 | 3 | 18 |
| mutillidae | Mutillidae | G | 92 | 24.330 | 22 | 74 | 1 | 55 | 8 | 0 | 1 | 4 | 5 | 0 | 19 |
| bwapp | bWAPP | G | 199 | 57.435 | 35 | 93 | 18 | 43 | 4 | 2 | 1 | 5 | 6 | 14 | 95 |
| **Total (43 projetos)** | | | | | **110** | **314** | 51 | 125 | 31 | 13 | 15 | 17 | 35 | 27 | 200 |

- O SARD não tem casos PHP de CWE-22 (`mapeamentos/sard-selecao.json`); Path Traversal vem dos projetos de vários arquivos.
- O bWAPP e o Mutillidae têm 167 dos 314 itens (53%) e 79% das linhas. Como as métricas totais somam as contagens
  (micro), eles pesam muito no total: no artigo, leia também os recortes por fonte e por faixa.
- O bWAPP (CC BY-NC-ND 4.0) não é versionado: gere a cópia com `php bin/prepare-bwapp` (detalhes em
  [projetos/FONTES.md](projetos/FONTES.md), seção 4).

### A IA (tarefa 05)

> **Revisão de 14/11/2026:** o protocolo em uso é o `ia-agente-v2` (prompt `v2`): a IA roda como agente (Claude Code,
> `claude-opus-5-5`, só `Read`/`Grep`/`Glob`) numa cópia isolada do projeto, pelo `bin/run-ai-agente`. Detalhes em
> [docs/metodologia-avaliacao.md](../docs/metodologia-avaliacao.md), seção 5.3. O texto abaixo descreve o protocolo do
> chat (v1), que não chegou a ser usado; o importador, as tentativas e os registros continuam os mesmos.

A IA **não é chamada por API**: a consulta é manual, pelo chat do claude.ai (Claude Opus 5.5), com **uma execução por
projeto**. O `bin/run-ai` só prepara o texto que o usuário cola e importa a resposta colada.

- **Protocolo:** [docs/metodologia-avaliacao.md](../docs/metodologia-avaliacao.md), seções 5.3 (decisões) e 5.4 (como o
  `bin/run-ai` as aplica). O que o protocolo fixa (acesso, modelo padrão, versão do prompt, nº de novas tentativas, pasta
  dos exports) está em `ia/config.json`, e o SHA-256 do arquivo vai no registro de cada execução. Modelo, data da
  consulta e raciocínio estendido são informados à mão no `--import`.
- **Prompt:** `ia/prompts/<versão>/prompt.md`, um texto só (o chat não tem mensagem de sistema), com o código no lugar de
  `{{PROJETO}}`. Para mudar um prompt já usado, crie a próxima versão (`v2`) e gere o manifesto uma única vez com
  `php bin/run-ai --prompt v2 --gerar-manifesto`; o `bin/run-ai` recusa uma versão cujo `prompt.md` não bate com o
  `sha256.json`. A `v1` ainda não foi usada em nenhuma consulta.
- **Exports:** a pasta padrão é `/ia/export`, que no container é a pasta `~/tcc-ia` do computador (volume do
  `docker-compose.yml`, **fora do repositório**: o `--export` recusa gravar dentro dele, e os exports não são versionados
  no git). O container precisa ser recriado uma vez (`docker compose up -d`) para o volume aparecer. A saída é
  determinística (mesmo prompt e mesmo código geram o mesmo SHA-256, registrado na importação).
- **Resposta fora do formato ou recusa:** o `--import` diz para reenviar o **mesmo** arquivo exportado num chat novo, sem
  corrigir nem comentar a resposta anterior, e o usuário importa a nova resposta (até 2 novas tentativas). Na 3ª falha
  grava `"achados": []` com a falha registrada. Códigos de saída: 0 aceita, 1 reenviar, 3 3ª falha gravada, 2 erro de uso.
- **Variância:** com uma execução por projeto, a variância da IA não é medida, e o `bin/evaluate` não calcula média nem
  desvio-padrão dela (metodologia, seções 5.3 e 7.6).

Exemplo completo, com o resultado conferido à mão no teste `tests/Evaluation/EndToEndTest.php`: o mini-dataset de
`tests/Fixtures/evaluation/mini-dataset/` (`php bin/evaluate --base tests/Fixtures/evaluation/mini-dataset --saida <pasta>`).
