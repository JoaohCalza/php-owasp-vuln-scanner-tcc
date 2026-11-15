# Resultados da avaliação: `gabarito-v1`

> Gerado por `bin/evaluate`. Regras de contagem e convenções em `docs/metodologia-avaliacao.md` (seções 2, 3 e 7). "—" = indefinido (divisão por zero). Totais = soma das contagens de todos os projetos. A IA tem uma execução por projeto: as células são os valores dessa execução, sem média nem desvio-padrão. Os valores de cada projeto estão nos CSVs desta pasta, e cada VP, FP e FN está em `decisoes.csv`.

## 1. Conjunto avaliado

| Projetos | Linhas PHP | Itens do gabarito | Itens entre arquivos | Casos seguros | Faixa P | Faixa M | Faixa G |
|---|---|---|---|---|---|---|---|
| 42 | 45.793 | 221 | 75 | 105 | 37 | 2 | 3 |

Versões do gabarito: 1. Projetos: `dvwa`, `mutillidae`, `proprio-g-01`, `proprio-g-02`, `proprio-m-01`, `proprio-p-01`, `sard-01`, `sard-02`, `sard-03`, `sard-04`, `sard-05`, `sard-06`, `sard-07`, `sard-08`, `sard-09`, `sard-10`, `sard-11`, `sard-12`, `sard-13`, `sard-14`, `sard-15`, `sard-16`, `sard-17`, `sard-18`, `sard-19`, `sard-20`, `sard-21`, `sard-22`, `sard-23`, `sard-24`, `sard-25`, `sard-26`, `sard-27`, `sard-28`, `sard-29`, `sard-30`, `sard-31`, `sard-32`, `sard-33`, `sard-34`, `sard-35`, `sard-36`.

| Abordagem | Execuções | Versões (registros/algoritmo) |
|---|---|---|
| Algoritmo | 1 | commit bc2b8f9c9393; phpstan PHPStan - PHP Static Analysis Tool 2.3.2; psalm Psalm 6.20.1@376425b8e67b79773add388e16b4f6be5693dc87 |
| IA (claude-opus-5-5) | 1 | — |

## 2. Resultado geral

| Abordagem | Itens | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|
| Algoritmo | 221 | 161 | 37 | 60 | 0,813 | 0,729 | 0,768 |
| IA (claude-opus-5-5) | 221 | 217 | 18 | 4 | 0,923 | 0,982 | 0,952 |

## 3. Por categoria

### Algoritmo

| Categoria | Itens | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|
| SQL_INJECTION | 33 | 17 | 0 | 16 | 1,000 | 0,515 | 0,680 |
| XSS | 82 | 53 | 20 | 29 | 0,726 | 0,646 | 0,684 |
| COMMAND_INJECTION | 27 | 17 | 2 | 10 | 0,895 | 0,630 | 0,739 |
| CODE_INJECTION | 11 | 10 | 1 | 1 | 0,909 | 0,909 | 0,909 |
| FILE_INCLUSION | 14 | 13 | 0 | 1 | 1,000 | 0,929 | 0,963 |
| PATH_TRAVERSAL | 12 | 10 | 2 | 2 | 0,833 | 0,833 | 0,833 |
| CREDENCIAL_HARDCODED | 29 | 29 | 12 | 0 | 0,707 | 1,000 | 0,829 |
| CRIPTO_INSEGURA | 13 | 12 | 0 | 1 | 1,000 | 0,923 | 0,960 |
| TOTAL | 221 | 161 | 37 | 60 | 0,813 | 0,729 | 0,768 |

### IA (claude-opus-5-5)

| Categoria | Itens | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|
| SQL_INJECTION | 33 | 33 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| XSS | 82 | 78 | 15 | 4 | 0,839 | 0,951 | 0,891 |
| COMMAND_INJECTION | 27 | 27 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| CODE_INJECTION | 11 | 11 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| FILE_INCLUSION | 14 | 14 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| PATH_TRAVERSAL | 12 | 12 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| CREDENCIAL_HARDCODED | 29 | 29 | 3 | 0 | 0,906 | 1,000 | 0,951 |
| CRIPTO_INSEGURA | 13 | 13 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| TOTAL | 221 | 217 | 18 | 4 | 0,923 | 0,982 | 0,952 |

## 4. Por faixa de tamanho

Faixas (seção 5.1 da metodologia): P < 500 linhas; M de 500 a 5.000; G > 5.000.

### Algoritmo

| Faixa | Projetos | Linhas | Itens | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|---|---|
| P | 37 | 1.200 | 49 | 49 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| M | 2 | 6.116 | 44 | 33 | 4 | 11 | 0,892 | 0,750 | 0,815 |
| G | 3 | 38.477 | 128 | 79 | 33 | 49 | 0,705 | 0,617 | 0,658 |

### IA (claude-opus-5-5)

| Faixa | Projetos | Linhas | Itens | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|---|---|
| P | 37 | 1.200 | 49 | 49 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| M | 2 | 6.116 | 44 | 42 | 17 | 2 | 0,712 | 0,955 | 0,816 |
| G | 3 | 38.477 | 128 | 126 | 1 | 2 | 0,992 | 0,984 | 0,988 |

## 5. Por tipo de fluxo

Só o recall é definido por tipo de fluxo (pelo `entre_arquivos` do gabarito). "FP pela origem do achado": FPs cujo achado declara a origem em outro arquivo (linha entre_arquivos) ou não (linha mesmo_arquivo). Acerto da origem: VPs entre arquivos cuja origem está no mesmo arquivo e a até 3 linhas de distância da origem do gabarito.

### Algoritmo

| Fluxo | Itens | VP | FN | Recall | Origem correta | Acerto da origem | FP pela origem do achado |
|---|---|---|---|---|---|---|---|
| mesmo_arquivo | 146 | 120 | 26 | 0,822 | — | — | 26 |
| entre_arquivos | 75 | 41 | 34 | 0,547 | 30 | 0,732 | 11 |

### IA (claude-opus-5-5)

| Fluxo | Itens | VP | FN | Recall | Origem correta | Acerto da origem | FP pela origem do achado |
|---|---|---|---|---|---|---|---|
| mesmo_arquivo | 146 | 146 | 0 | 1,000 | — | — | 18 |
| entre_arquivos | 75 | 71 | 4 | 0,947 | 70 | 0,986 | 0 |

## 6. Por fonte do projeto

### Algoritmo

| Fonte | Projetos | Linhas | Itens | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|---|---|
| DVWA | 1 | 2.719 | 24 | 16 | 4 | 8 | 0,800 | 0,667 | 0,727 |
| Mutillidae | 1 | 24.330 | 74 | 39 | 28 | 35 | 0,582 | 0,527 | 0,553 |
| NIST SARD | 36 | 707 | 37 | 37 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| Projeto próprio | 4 | 18.037 | 86 | 69 | 5 | 17 | 0,932 | 0,802 | 0,863 |

### IA (claude-opus-5-5)

| Fonte | Projetos | Linhas | Itens | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|---|---|
| DVWA | 1 | 2.719 | 24 | 22 | 17 | 2 | 0,564 | 0,917 | 0,698 |
| Mutillidae | 1 | 24.330 | 74 | 72 | 1 | 2 | 0,986 | 0,973 | 0,980 |
| NIST SARD | 36 | 707 | 37 | 37 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| Projeto próprio | 4 | 18.037 | 86 | 86 | 0 | 0 | 1,000 | 1,000 | 1,000 |

## 7. Concordância entre abordagens

Por item do gabarito: encontrado por ambas, só pelo algoritmo, só pela IA ou por nenhuma. Base principal: maioria das execuções da IA (detalhe por item em `concordancia.csv`).

| Modelo | Base | Itens | Ambos | Só algoritmo | Só IA | Nenhuma |
|---|---|---|---|---|---|---|
| IA (claude-opus-5-5) | execução 1 | 221 | 160 | 1 | 57 | 3 |
| IA (claude-opus-5-5) | maioria (VP em ≥ 1 de 1 execuções) | 221 | 160 | 1 | 57 | 3 |

## 8. Concordância de severidade (itens que as duas abordagens acertaram)

### Algoritmo x IA (claude-opus-5-5)

Linhas: severidade do algoritmo; colunas: severidade da IA (soma das execuções; cada item conta uma vez por execução em que as duas acertaram).

| Algoritmo \ IA | CRITICA | ALTA | MEDIA | BAIXA |
|---|---|---|---|---|
| CRITICA | 48 | 0 | 0 | 0 |
| ALTA | 0 | 101 | 0 | 0 |
| MEDIA | 0 | 0 | 11 | 0 |
| BAIXA | 0 | 0 | 0 | 0 |

Taxa de concordância (diagonal / total): execução 1: 1,000.

## 9. Métricas secundárias

| Abordagem | Achados válidos | Duplicatas | Erros de classificação | Fora do escopo | FP em casos seguros | Quase acertos |
|---|---|---|---|---|---|---|
| Algoritmo | 198 | 0 | 0 | 0 | 10 | 12 |
| IA (claude-opus-5-5) | 235 | 0 | 0 | 0 | 3 | 21 |

### Formato das respostas da IA (registros da tarefa 05)

Falha de formato e recusa contam como `"achados": []` (todos os itens viram FN).

| Modelo | Execução | Projetos | Válidos | Em bloco Markdown | Falha de formato | Recusa | Sem registro | Tentativas | Taxa de falha de formato |
|---|---|---|---|---|---|---|---|---|---|
| IA (claude-opus-5-5) | 1 | 42 | 42 | 0 | 0 | 0 | 0 | 42 | 0,000 |

## 10. Avisos

- gabaritos/mutillidae.json: vulnerabilidade nº 9 (id V9): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/mutillidae.json: vulnerabilidade nº 10 (id V10): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/mutillidae.json: vulnerabilidade nº 23 (id V23): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/mutillidae.json: vulnerabilidade nº 26 (id V26): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/mutillidae.json: vulnerabilidade nº 27 (id V27): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/mutillidae.json: vulnerabilidade nº 30 (id V30): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/mutillidae.json: vulnerabilidade nº 33 (id V33): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/mutillidae.json: vulnerabilidade nº 35 (id V35): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/mutillidae.json: vulnerabilidade nº 37 (id V37): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/mutillidae.json: vulnerabilidade nº 39 (id V39): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/mutillidae.json: vulnerabilidade nº 54 (id V54): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/mutillidae.json: vulnerabilidade nº 72 (id V72): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/mutillidae.json: vulnerabilidade nº 74 (id V74): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/mutillidae.json: itens V14 e V15 (XSS) estão a até 3 linhas um do outro em includes/header.php: um achado entre os dois casa com só um deles
- gabaritos/mutillidae.json: itens V15 e V16 (XSS) estão a até 3 linhas um do outro em includes/header.php: um achado entre os dois casa com só um deles
- gabaritos/mutillidae.json: itens V19 e V20 (XSS) estão a até 3 linhas um do outro em includes/help-button.inc: um achado entre os dois casa com só um deles
- gabaritos/mutillidae.json: itens V47 e V48 (XSS) estão a até 3 linhas um do outro em browser-info.php: um achado entre os dois casa com só um deles
- gabaritos/mutillidae.json: itens V69 e V70 (CREDENCIAL_HARDCODED) estão a até 3 linhas um do outro em classes/MySQLHandler.php: um achado entre os dois casa com só um deles

Entradas usadas (SHA-256 de cada gabarito, saída e registro): `metricas.json`.
