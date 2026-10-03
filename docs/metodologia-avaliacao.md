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

## 5. Pendências

- [x] Formato de resposta exigido → [formato-saida.md](formato-saida.md)
- [ ] Protocolo da IA: modelo, versão, prompt padronizado, temperatura, número de execuções (outubro)
- [ ] Como enviar projetos que excedem a janela de contexto da IA
- [ ] Datasets com ground truth e faixas de tamanho e complexidade
- [ ] Formato do arquivo de ground truth (ex.: JSON/CSV com arquivo, linha, CWE, categoria, fluxo entre arquivos sim/não)
- [ ] Script de cálculo automático das métricas
