# Resultados da avaliação: `gabarito-v2`

> Gerado por `bin/evaluate`. Regras de contagem e convenções em `docs/metodologia-avaliacao.md` (seções 2, 3 e 7). "—" = indefinido (divisão por zero). Totais = soma das contagens de todos os projetos. A IA tem uma execução por projeto: as células são os valores dessa execução, sem média nem desvio-padrão. Os valores de cada projeto estão nos CSVs desta pasta, e cada VP, FP e FN está em `decisoes.csv`.

## 1. Conjunto avaliado

| Projetos | Linhas PHP | Itens do gabarito | Itens entre arquivos | Casos seguros | Faixa P | Faixa M | Faixa G |
|---|---|---|---|---|---|---|---|
| 43 | 103.228 | 314 | 110 | 200 | 37 | 2 | 4 |

Versões do gabarito: 1. Projetos: `bwapp`, `dvwa`, `mutillidae`, `proprio-g-01`, `proprio-g-02`, `proprio-m-01`, `proprio-p-01`, `sard-01`, `sard-02`, `sard-03`, `sard-04`, `sard-05`, `sard-06`, `sard-07`, `sard-08`, `sard-09`, `sard-10`, `sard-11`, `sard-12`, `sard-13`, `sard-14`, `sard-15`, `sard-16`, `sard-17`, `sard-18`, `sard-19`, `sard-20`, `sard-21`, `sard-22`, `sard-23`, `sard-24`, `sard-25`, `sard-26`, `sard-27`, `sard-28`, `sard-29`, `sard-30`, `sard-31`, `sard-32`, `sard-33`, `sard-34`, `sard-35`, `sard-36`.

| Abordagem | Execuções | Versões (registros/algoritmo) |
|---|---|---|
| Algoritmo | 1 | commit 06d7c8fd32e1; phpstan PHPStan - PHP Static Analysis Tool 2.3.2; psalm Psalm 6.20.1@376425b8e67b79773add388e16b4f6be5693dc87 / commit bc2b8f9c9393; phpstan PHPStan - PHP Static Analysis Tool 2.3.2; psalm Psalm 6.20.1@376425b8e67b79773add388e16b4f6be5693dc87 |
| IA (claude-opus-5-5) | 1 | — |

## 2. Resultado geral

| Abordagem | Itens | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|
| Algoritmo | 314 | 246 | 83 | 68 | 0,748 | 0,783 | 0,765 |
| IA (claude-opus-5-5) | 314 | 302 | 53 | 12 | 0,851 | 0,962 | 0,903 |

## 3. Por categoria

### Algoritmo

| Categoria | Itens | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|
| SQL_INJECTION | 51 | 32 | 28 | 19 | 0,533 | 0,627 | 0,577 |
| XSS | 125 | 92 | 28 | 33 | 0,767 | 0,736 | 0,751 |
| COMMAND_INJECTION | 31 | 21 | 2 | 10 | 0,913 | 0,677 | 0,778 |
| CODE_INJECTION | 13 | 12 | 1 | 1 | 0,923 | 0,923 | 0,923 |
| FILE_INCLUSION | 15 | 14 | 1 | 1 | 0,933 | 0,933 | 0,933 |
| PATH_TRAVERSAL | 17 | 14 | 8 | 3 | 0,636 | 0,824 | 0,718 |
| CREDENCIAL_HARDCODED | 35 | 35 | 15 | 0 | 0,700 | 1,000 | 0,824 |
| CRIPTO_INSEGURA | 27 | 26 | 0 | 1 | 1,000 | 0,963 | 0,981 |
| TOTAL | 314 | 246 | 83 | 68 | 0,748 | 0,783 | 0,765 |

### IA (claude-opus-5-5)

| Categoria | Itens | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|
| SQL_INJECTION | 51 | 51 | 29 | 0 | 0,638 | 1,000 | 0,779 |
| XSS | 125 | 115 | 17 | 10 | 0,871 | 0,920 | 0,895 |
| COMMAND_INJECTION | 31 | 31 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| CODE_INJECTION | 13 | 13 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| FILE_INCLUSION | 15 | 15 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| PATH_TRAVERSAL | 17 | 15 | 4 | 2 | 0,789 | 0,882 | 0,833 |
| CREDENCIAL_HARDCODED | 35 | 35 | 3 | 0 | 0,921 | 1,000 | 0,959 |
| CRIPTO_INSEGURA | 27 | 27 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| TOTAL | 314 | 302 | 53 | 12 | 0,851 | 0,962 | 0,903 |

## 4. Por faixa de tamanho

Faixas (seção 5.1 da metodologia): P < 500 linhas; M de 500 a 5.000; G > 5.000.

### Algoritmo

| Faixa | Projetos | Linhas | Itens | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|---|---|
| P | 37 | 1.200 | 49 | 49 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| M | 2 | 6.116 | 44 | 33 | 4 | 11 | 0,892 | 0,750 | 0,815 |
| G | 4 | 95.912 | 221 | 164 | 79 | 57 | 0,675 | 0,742 | 0,707 |

### IA (claude-opus-5-5)

| Faixa | Projetos | Linhas | Itens | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|---|---|
| P | 37 | 1.200 | 49 | 49 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| M | 2 | 6.116 | 44 | 42 | 17 | 2 | 0,712 | 0,955 | 0,816 |
| G | 4 | 95.912 | 221 | 211 | 36 | 10 | 0,854 | 0,955 | 0,902 |

## 5. Por tipo de fluxo

Só o recall é definido por tipo de fluxo (pelo `entre_arquivos` do gabarito). "FP pela origem do achado": FPs cujo achado declara a origem em outro arquivo (linha entre_arquivos) ou não (linha mesmo_arquivo). Acerto da origem: VPs entre arquivos cuja origem está no mesmo arquivo e a até 3 linhas de distância da origem do gabarito.

### Algoritmo

| Fluxo | Itens | VP | FN | Recall | Origem correta | Acerto da origem | FP pela origem do achado |
|---|---|---|---|---|---|---|---|
| mesmo_arquivo | 204 | 171 | 33 | 0,838 | — | — | 60 |
| entre_arquivos | 110 | 75 | 35 | 0,682 | 30 | 0,400 | 23 |

### IA (claude-opus-5-5)

| Fluxo | Itens | VP | FN | Recall | Origem correta | Acerto da origem | FP pela origem do achado |
|---|---|---|---|---|---|---|---|
| mesmo_arquivo | 204 | 196 | 8 | 0,961 | — | — | 53 |
| entre_arquivos | 110 | 106 | 4 | 0,964 | 105 | 0,991 | 0 |

## 6. Por fonte do projeto

### Algoritmo

| Fonte | Projetos | Linhas | Itens | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|---|---|
| DVWA | 1 | 2.719 | 24 | 16 | 4 | 8 | 0,800 | 0,667 | 0,727 |
| Mutillidae | 1 | 24.330 | 74 | 39 | 28 | 35 | 0,582 | 0,527 | 0,553 |
| NIST SARD | 36 | 707 | 37 | 37 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| Projeto próprio | 4 | 18.037 | 86 | 69 | 5 | 17 | 0,932 | 0,802 | 0,863 |
| bWAPP | 1 | 57.435 | 93 | 85 | 46 | 8 | 0,649 | 0,914 | 0,759 |

### IA (claude-opus-5-5)

| Fonte | Projetos | Linhas | Itens | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|---|---|
| DVWA | 1 | 2.719 | 24 | 22 | 17 | 2 | 0,564 | 0,917 | 0,698 |
| Mutillidae | 1 | 24.330 | 74 | 72 | 1 | 2 | 0,986 | 0,973 | 0,980 |
| NIST SARD | 36 | 707 | 37 | 37 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| Projeto próprio | 4 | 18.037 | 86 | 86 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| bWAPP | 1 | 57.435 | 93 | 85 | 35 | 8 | 0,708 | 0,914 | 0,798 |

## 7. Concordância entre abordagens

Por item do gabarito: encontrado por ambas, só pelo algoritmo, só pela IA ou por nenhuma. Base principal: maioria das execuções da IA (detalhe por item em `concordancia.csv`).

| Modelo | Base | Itens | Ambos | Só algoritmo | Só IA | Nenhuma |
|---|---|---|---|---|---|---|
| IA (claude-opus-5-5) | execução 1 | 314 | 239 | 7 | 63 | 5 |
| IA (claude-opus-5-5) | maioria (VP em ≥ 1 de 1 execuções) | 314 | 239 | 7 | 63 | 5 |

## 8. Concordância de severidade (itens que as duas abordagens acertaram)

### Algoritmo x IA (claude-opus-5-5)

Linhas: severidade do algoritmo; colunas: severidade da IA (soma das execuções; cada item conta uma vez por execução em que as duas acertaram).

| Algoritmo \ IA | CRITICA | ALTA | MEDIA | BAIXA |
|---|---|---|---|---|
| CRITICA | 70 | 0 | 0 | 0 |
| ALTA | 0 | 158 | 0 | 0 |
| MEDIA | 0 | 0 | 11 | 0 |
| BAIXA | 0 | 0 | 0 | 0 |

Taxa de concordância (diagonal / total): execução 1: 1,000.

## 9. Métricas secundárias

| Abordagem | Achados válidos | Duplicatas | Erros de classificação | Fora do escopo | FP em casos seguros | Quase acertos |
|---|---|---|---|---|---|---|
| Algoritmo | 329 | 0 | 1 | 0 | 50 | 0 |
| IA (claude-opus-5-5) | 355 | 0 | 0 | 0 | 36 | 0 |

### Formato das respostas da IA (registros da tarefa 05)

Falha de formato e recusa contam como `"achados": []` (todos os itens viram FN).

| Modelo | Execução | Projetos | Válidos | Em bloco Markdown | Falha de formato | Recusa | Sem registro | Tentativas | Taxa de falha de formato |
|---|---|---|---|---|---|---|---|---|---|
| IA (claude-opus-5-5) | 1 | 43 | 43 | 0 | 0 | 0 | 0 | 43 | 0,000 |

## 10. Avisos

- gabaritos/bwapp.json: vulnerabilidade nº 1 (id V1): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 2 (id V2): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 3 (id V3): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 4 (id V4): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 6 (id V6): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 7 (id V7): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 8 (id V8): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 9 (id V9): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 10 (id V10): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 11 (id V11): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 13 (id V13): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 14 (id V14): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 15 (id V15): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 16 (id V16): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 17 (id V17): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 18 (id V18): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 23 (id V23): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 31 (id V31): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 32 (id V32): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 36 (id V36): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 39 (id V39): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 40 (id V40): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 41 (id V41): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 43 (id V43): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 50 (id V50): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 51 (id V51): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 52 (id V52): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 53 (id V53): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 54 (id V54): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 55 (id V55): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 57 (id V57): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 62 (id V62): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 63 (id V63): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 64 (id V64): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: vulnerabilidade nº 65 (id V65): "entre_arquivos" é true, mas a origem está no mesmo arquivo do sink; confirme que o fluxo passa por outro arquivo
- gabaritos/bwapp.json: itens V19 e V20 (XSS) estão a até 3 linhas um do outro em ldap_connect.php: um achado entre os dois casa com só um deles
- gabaritos/bwapp.json: itens V20 e V21 (XSS) estão a até 3 linhas um do outro em ldap_connect.php: um achado entre os dois casa com só um deles
- gabaritos/bwapp.json: itens V21 e V22 (XSS) estão a até 3 linhas um do outro em ldap_connect.php: um achado entre os dois casa com só um deles
- gabaritos/bwapp.json: itens V45 e V46 (XSS) estão a até 3 linhas um do outro em page_094.php: um achado entre os dois casa com só um deles
- gabaritos/bwapp.json: itens V48 e V49 (XSS) estão a até 3 linhas um do outro em page_108.php: um achado entre os dois casa com só um deles
- gabaritos/bwapp.json: itens V58 e V59 (XSS) estão a até 3 linhas um do outro em page_144.php: um achado entre os dois casa com só um deles
- gabaritos/bwapp.json: itens V69 e V70 (PATH_TRAVERSAL) estão a até 3 linhas um do outro em page_076.php: um achado entre os dois casa com só um deles
- gabaritos/bwapp.json: itens V72 e V73 (PATH_TRAVERSAL) estão a até 3 linhas um do outro em page_093.php: um achado entre os dois casa com só um deles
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
- as saídas do algoritmo vieram de commits diferentes: 06d7c8fd32e17b517f5714be59ea2d1246f6ba53, bc2b8f9c9393ef52b8a05566dc1d6f19cceb47a0

Entradas usadas (SHA-256 de cada gabarito, saída e registro): `metricas.json`.
