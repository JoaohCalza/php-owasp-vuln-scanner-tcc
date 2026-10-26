# Metodologia de avaliação — ALGORITMO x IA

> Decidido em 23/09/2026. As regras abaixo valem **igualmente** para o algoritmo e para a IA.
> Escopo das categorias avaliadas: [escopo-vulnerabilidades.md](escopo-vulnerabilidades.md) (somente o que está "dentro").

## 0. Ground truth (gabarito)

O **ground truth** é a lista das vulnerabilidades que **realmente existem** em cada projeto de teste (arquivo, linha,
categoria), conferida antes dos experimentos. As respostas do algoritmo e da IA são comparadas com essa mesma lista.
Pode vir de projetos já documentados (DVWA, bWAPP, NIST SARD) e/ou de projetos criados com falhas inseridas de propósito.
Contém **só** vulnerabilidades dentro do escopo.

## 1. Unidade de contagem

**Uma vulnerabilidade = um sink.** Ela é identificada por **arquivo + linha do sink + categoria (CWE do escopo)**.

- Várias sources que chegam ao **mesmo** sink contam como **1** vulnerabilidade.
- O mesmo dado que chega a **sinks diferentes** conta como **uma vulnerabilidade por sink**.
- Nas vulnerabilidades estruturais (7 Credenciais, 8 Criptografia), o "sink" é a linha do literal ou da chamada
  insegura (ex.: a linha do `$password = '...'`, do `md5($senha)` ou do `openssl_encrypt(..., 'des-ecb', ...)`).
- Quando o fluxo atravessa arquivos, vale a linha do **sink** (onde o dado é usado), e não a da source.

## 2. Correspondência (matching) entre achado e ground truth

Um achado **corresponde** a uma vulnerabilidade do ground truth quando:
1. está no **mesmo arquivo**;
2. a linha está a no máximo **±3 linhas** da linha anotada; e
3. a **categoria** é a mesma (uma das 8 do escopo).

Cada item do ground truth pode ser casado com no máximo um achado. Se houver mais de um candidato, fica o de linha
mais próxima.

## 3. Classificação

| Situação | Contagem |
|---|---|
| Achado corresponde a um item do ground truth | **VP** |
| Achado sem item correspondente | **FP** |
| Item do ground truth sem achado correspondente | **FN** |
| **Local certo, categoria errada** (arquivo e linha batem, categoria não) | **1 FP + 1 FN** na métrica principal, **e** registrado numa tabela à parte ("erro de classificação") |
| **Duplicata** (mais de um achado casando com o mesmo item) | **1 VP**, e as repetições são **ignoradas**. O número de duplicatas é registrado como métrica secundária (ruído) |
| Achado de categoria **fora do escopo** (ex.: IA reporta CSRF) | **Ignorado** nas métricas e registrado à parte como "fora do escopo" |

## 4. Métricas

Métricas principais, por abordagem (algoritmo, IA), por categoria e no total:

- **Precision** = VP / (VP + FP)
- **Recall** = VP / (VP + FN)
- **F1-Score** = 2 · P · R / (P + R)
- Números absolutos de **VP, FP e FN**

Métricas secundárias:
- Erros de classificação (local certo, categoria errada)
- Duplicatas
- Achados fora do escopo
- **Correspondência entre abordagens:** vulnerabilidades encontradas por ambas, só pelo algoritmo, só pela IA, por nenhuma
- **Degradação:** métricas por faixa de tamanho e complexidade do projeto e por tipo de fluxo (mesmo arquivo x entre arquivos)

## 5. Decisões de 26/10/2026: faixas, dataset e protocolo da IA

> Tomadas com o usuário antes das tarefas 03, 04 e 05. Cada tarefa completa esta seção com os detalhes de
> implementação, sem mudar as decisões.

### 5.1 Faixas de tamanho

Contadas em linhas dos arquivos PHP analisados (o mesmo conjunto de arquivos que o algoritmo e a IA recebem), pelo
`bin/project-stats`:

| Faixa | Linhas |
|---|---|
| P | < 500 |
| M | 500 a 5.000 |
| G | > 5.000 |

### 5.2 Composição do dataset (~43 projetos)

| Fonte | Quantidade | Faixa | Gabarito |
|---|---|---|---|
| NIST SARD, *PHP Vulnerability Test Suite* | ~36 casos de arquivo único, cada caso é um projeto. Amostra estratificada pelas CWEs do escopo disponíveis no SARD (89, 79, 78, 94/95, 98, 22): 4 vulneráveis + 2 seguros por CWE, só casos cuja source é superglobal HTTP | P | Publicado pelo SARD e conferido contra o escopo |
| DVWA, com commit fixado | 1 projeto; gabarito só nos módulos e níveis do escopo | Medida pelo `bin/project-stats` | Anotado manualmente |
| Projetos próprios | 6, sendo 2 por faixa (~400, ~3.000 e ~6.000–9.000 linhas), com fluxos entre arquivos de 1, 2 e 3+ saltos e iscas (sanitizer correto, prepared statement, whitelist, `md5` fora de contexto de senha) e casos de proteção parcial | P, M e G | Anotado na criação |

- **Revisão do gabarito:** o agente propõe; o usuário revisa e aprova **projeto por projeto** e cria a tag
  `gabarito-v1` antes de qualquer execução do algoritmo ou da IA.
- **Ameaça à validade a declarar (tarefa 04):** os projetos próprios são gerados por agentes Claude, da mesma família
  do modelo avaliado (5.3). Mitigação: resultados também separados por fonte (SARD e DVWA não foram gerados por IA),
  neutralização do código e revisão do gabarito pelo usuário.

### 5.3 Protocolo da IA

| Item | Decisão |
|---|---|
| Modelo | **Claude Opus 5.5**, ID `claude-opus-5-5` (Anthropic), um modelo só. Os modelos atuais da Anthropic não têm ID com data: o ID é a versão. O registro de cada execução grava o `model` devolvido pela API e a versão da API (`anthropic-version`) |
| Temperatura | **Não configurável:** os modelos atuais rejeitam `temperature`, `top_p` e `top_k`, e a amostragem é a padrão. A variância é medida pelas repetições |
| Raciocínio (thinking) | Sempre ligado no Opus 5.5 (não pode ser desligado). `effort` fixado em **`high`** (o padrão do modelo é `medium`) e registrado |
| Limite de saída | 64.000 tokens, com streaming. O `stop_reason` é registrado; resposta truncada conta como fora do formato |
| Execuções | **3 por projeto.** Métricas por execução, mais média e desvio-padrão amostral (tarefa 03) |
| Entrada | **Projeto inteiro numa única chamada**, com os mesmos arquivos que o algoritmo analisa (filtro compartilhado com o `app/ZipExtractor.php`), em ordem alfabética de caminho, cabeçalho `=== arquivo: <caminho> ===` e **linhas numeradas** no formato `  12| código` |
| Projeto maior que a janela | Com janela de 1M tokens, nenhum caso é esperado. Se ocorrer, o projeto é **excluído da comparação e reportado**. O projeto não é dividido, para a IA não perder a visão do fluxo entre arquivos |
| Formato da resposta | Definido só pela instrução no prompt. **JSON dentro de bloco Markdown é aceito** e contado à parte. JSON inválido ou fora do formato → até 2 novas tentativas → `"achados": []` e falha registrada |
| Recusa do modelo | `stop_reason: "refusal"` **sem fallback** para outro modelo (a resposta tem de vir do modelo declarado). Segue a regra das 2 novas tentativas e é registrada à parte |
| Preço de referência | US$ 4 / US$ 20 por milhão de tokens de entrada / saída (tabela da Anthropic em 26/10/2026), num arquivo de configuração, nunca no código |
| Orçamento | Estimativa de tokens e custo pelo `bin/run-ai --dry-run`. A execução real só acontece com aprovação explícita do usuário. Ordem de grandeza prevista: US$ 20–40 para o dataset inteiro |

## 6. Pendências

- [x] Formato de resposta exigido → [formato-saida.md](formato-saida.md)
- [ ] Protocolo da IA: modelo, versão, prompt padronizado, temperatura, número de execuções (outubro). Modelo,
  parâmetros e execuções decididos em 26/10/2026 (seção 5.3); falta o prompt versionado (tarefa 05)
- [x] Como enviar projetos que excedem a janela de contexto da IA → projeto inteiro numa chamada; se exceder, é
  excluído e reportado (seção 5.3)
- [ ] Datasets com ground truth e faixas de tamanho e complexidade
- [ ] Formato do arquivo de ground truth (ex.: JSON/CSV com arquivo, linha, CWE, categoria, fluxo entre arquivos sim/não)
- [ ] Script de cálculo automático das métricas
