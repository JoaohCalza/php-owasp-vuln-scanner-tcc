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
├── gabaritos/CHANGELOG.md                               toda alteração no gabarito depois de congelado (tag gabarito-v1)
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

# 4. IA, passo 1: exportar o texto de cada projeto (prompt + código), um <projeto>.md por projeto, para colar no chat.
#    A pasta padrão é /ia/export (a ~/tcc-ia do computador); o comando recusa gravar dentro do repositório.
php bin/run-ai --export                        # todos os projetos; ou --projeto a,b; ou --saida <pasta>

# 5. IA, passo 2 (feito pelo usuário, no navegador): abrir um chat NOVO do claude.ai (Claude Opus 5.5, sem Projetos,
#    memória desligada, sem anexos), colar o conteúdo do .md como a primeira mensagem, copiar a resposta, sem editá-la, para
#    um arquivo (ex.: /ia/respostas/<projeto>.txt) e anotar se o raciocínio estendido estava ligado.

# 6. IA, passo 3: importar a resposta (uma tentativa por chamada; --modelo, --data e --recusa são opcionais)
php bin/run-ai --import <projeto> /ia/respostas/<projeto>.txt --raciocinio sim
php bin/run-ai --status                        # concluídos, em andamento e não iniciados

# 7. Calcular as métricas (grava em experimentos/metricas/<rotulo>/; --projetos e --modelos restringem)
php bin/evaluate --rotulo gabarito-v1
```

### A IA (tarefa 05)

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
