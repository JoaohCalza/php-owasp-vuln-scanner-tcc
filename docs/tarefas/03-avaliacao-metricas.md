# Tarefa 03 — Infraestrutura de avaliação: gabarito, execução em lote e métricas

## Seu papel

Você é um engenheiro de software com experiência em **avaliação experimental** de ferramentas de análise (precision,
recall, F1, protocolos reprodutíveis). Vai construir a infraestrutura que transforma as saídas do algoritmo e da IA nas
métricas do artigo do TCC. **Cada número do artigo vai sair deste código.** Por isso ele precisa ser correto, auditável
(cada decisão de VP/FP/FN rastreável), determinístico e coberto por testes.

## Leia antes de escrever código

1. `CLAUDE.md`, seção "Avaliação experimental".
2. `docs/metodologia-avaliacao.md`: **as regras de contagem que você vai implementar**, sem reinterpretar.
3. `docs/formato-saida.md`: o JSON do algoritmo e da IA, as regras de saída e o tratamento de formato inválido.
4. `docs/escopo-vulnerabilidades.md`: as 8 categorias e os CWEs aceitos.

Os docs são a fonte de verdade. Se encontrar uma ambiguidade, escolha a interpretação mais conservadora, documente-a
em `docs/metodologia-avaliacao.md` e cite-a no relatório.

## Independência

Esta tarefa **não depende** da detecção (tarefas 01 e 02). Ela lê arquivos JSON e não chama o `Analyzer`, exceto no
executor em lote do item 4. Teste com JSONs escritos à mão.

**Isolamento:** o código de avaliação lê as duas saídas para comparar, mas **nunca** pode servir de caminho para a saída
do algoritmo chegar à IA.

## O que implementar

### 1. Estrutura de pastas em `experimentos/` (documente no `README` dessa pasta)

```
experimentos/
├── projetos/<projeto>/                     código dos projetos de teste (somente leitura)
├── gabaritos/<projeto>.json                ground truth
├── gabaritos/CHANGELOG.md                  toda alteração no gabarito depois de congelado
├── saidas/algoritmo/<projeto>.json         saída do bin/analyze
├── saidas/ia/<modelo>/<projeto>/execucao-<n>.json   resposta da IA já validada (tarefa 05)
├── registros/                              metadados das execuções (versões, tempos, tentativas)
└── metricas/<rotulo>/                      resultados (CSV, JSON e resumo.md)
```

### 2. Formato do gabarito (documente em `docs/metodologia-avaliacao.md`)

```json
{
  "projeto": "proprio-m-02",
  "fonte": "Projeto próprio (faixa M)",
  "versao_gabarito": 1,
  "metricas": { "arquivos": 18, "linhas": 2140, "fluxos_entre_arquivos": 5, "profundidade_include": 2, "faixa": "M" },
  "vulnerabilidades": [
    { "id": "V1", "categoria": "SQL_INJECTION", "cwe": 89, "arquivo": "src/Repo/UserRepo.php", "linha": 31,
      "entre_arquivos": true, "origem": { "arquivo": "public/user.php", "linha": 7 }, "observacao": "" }
  ],
  "casos_seguros": [
    { "arquivo": "public/busca.php", "linha": 22, "categoria": "XSS", "motivo": "htmlspecialchars com ENT_QUOTES" }
  ]
}
```

- `casos_seguros` é informativo. Não entra na contagem, mas serve para analisar os FPs.
- `metricas` é calculado por script (item 3), nunca à mão.
- `faixa` ❓: proponha os limites (ex.: P < 500 linhas, M 500–5.000, G > 5.000) e confirme com o usuário.
- Escreva um validador do gabarito: categorias e CWEs válidos, arquivo existente, linha dentro do arquivo, ids únicos,
  `origem` presente quando `entre_arquivos` for `true`.

### 3. `bin/project-stats <pasta>`

Calcula as métricas do projeto: arquivos PHP, linhas, profundidade máxima de `include`/`require` resolvível
estaticamente e nº de fluxos entre arquivos do gabarito. Use **o mesmo filtro de arquivos** da extração
(`app/ZipExtractor.php`: extensões aceitas e pastas `vendor/`, `.git/`, `node_modules/` ignoradas). Se for preciso
reutilizar, mova as listas para uma constante compartilhada; o algoritmo e a IA devem ver o **mesmo** conjunto de arquivos.

### 4. `bin/run-algorithm` (execução em lote)

- Roda `bin/analyze` em todos os projetos de `experimentos/projetos/` e grava em `experimentos/saidas/algoritmo/`.
- Registra em `experimentos/registros/` as versões das ferramentas (`Analyzer::toolVersions()`), o hash do commit
  (`git rev-parse HEAD`), a data, a duração por projeto e falhas.
- É idempotente (`--force` para refazer) e processa os projetos em ordem determinística.

### 5. Validador da saída (reutilizado pela tarefa 05)

Valida um JSON contra `docs/formato-saida.md`: campos obrigatórios, enums, CWE pertencente à categoria, `owasp` coerente
com o CWE e `origem` só nas categorias 1–6. Separa três casos:
- **(a)** JSON inválido ou fora do formato → falha de formato;
- **(b)** achado de categoria desconhecida → "fora do escopo";
- **(c)** achado válido.

Use as enums de `src/Enum/` como fonte das listas.

### 6. Motor de matching e métricas (`bin/evaluate`)

Implemente **exatamente** a seção 2 e 3 de `docs/metodologia-avaliacao.md`, por projeto e por execução.

1. **Normalização de caminho:** `\` → `/`, remover `./` e `/` iniciais, colapsar `//`. Comparação **case-sensitive**.
   Gere também uma tabela diagnóstica de "quase acertos" (mesmo nome de arquivo e linha ±3, caminho diferente) para
   auditoria; ela **não** muda a contagem.
2. **Candidatos:** pares (gabarito g, achado f) com mesmo arquivo, mesma categoria e |linha_f − linha_g| ≤ 3.
3. **Atribuição um-para-um:** ordene todos os pares candidatos por (distância, ordem de g, ordem de f) e atribua de
   forma gulosa quando g e f estão livres → **VP**.
4. **Achado restante que é candidato de um g já casado** → **duplicata** (não é FP; entra só na métrica secundária).
5. **Achado restante com algum g no mesmo arquivo e ±3 linhas, mas de outra categoria** → **FP**, mais um registro na
   tabela "erro de classificação". O g correspondente, se ficar sem par, também conta como FN.
6. **Demais achados** → **FP**. **Itens do gabarito sem par** → **FN**.
7. **Categoria desconhecida** → fora das métricas, registrada em "fora do escopo".

**Métricas:**
- **Precision, Recall e F1** por projeto, por categoria (VP e FN pela categoria do gabarito; FP pela categoria do achado)
  e no total (soma das contagens).
- **Divisão por zero:** valor `null`, exibido como "—". Documente a convenção.
- **Por faixa** de tamanho.
- **Por tipo de fluxo** (mesmo arquivo x entre arquivos, pelo `entre_arquivos` do gabarito). Aqui só o recall é
  definido; para FP, informe à parte quando o achado tem `origem` em outro arquivo.
- **Várias execuções da IA:** métricas por execução, mais **média e desvio-padrão amostral**. Documente se a
  concordância usa a maioria das execuções.

**Métricas secundárias:**
- duplicatas, erros de classificação, fora do escopo e falhas de formato (lidas dos registros da tarefa 05);
- **concordância entre abordagens** por item do gabarito: ambos, só o algoritmo, só a IA, nenhum;
- **concordância de severidade** nos itens que as duas abordagens acertaram (matriz de confusão);
- **acerto da `origem`** nos itens entre arquivos (mesmo arquivo e linha ±3 da origem do gabarito).

**Saídas em `experimentos/metricas/<rotulo>/`:**
- `resumo.md` (tabelas prontas para o artigo);
- `por_projeto.csv`, `por_categoria.csv`, `por_faixa.csv`, `por_fluxo.csv`, `concordancia.csv`;
- `erros_classificacao.csv`, `fora_escopo.csv`, `duplicatas.csv`;
- **`decisoes.csv`**: uma linha por decisão (projeto, abordagem, execução, id do gabarito, arquivo, linha do gabarito,
  linha do achado, categoria, resultado), para auditar qualquer número.

### 7. Testes (PHPUnit, no container)

Cubra cada regra com casos pequenos e explícitos:
- linha exatamente a ±3 (casa) e a ±4 (não casa);
- dois achados para um item (o mais próximo vira VP, o outro duplicata);
- dois itens próximos e um achado (casa só um);
- categoria errada no mesmo local;
- caminho com `./` e `\`;
- categoria desconhecida;
- divisão por zero;
- agregação de várias execuções;
- JSON inválido.

Inclua um teste de ponta a ponta com um mini-dataset de 2 projetos e o resultado esperado calculado à mão.

## Restrições

- **Onde fica o código:** em `src/Evaluation/` (namespace `Tcc\Evaluation`) ou num namespace próprio. Deixe claro que
  **não** faz parte do algoritmo de detecção.
- **Dependências:** não dependa de web nem de banco.
- **Convenções:** código em inglês e PSR-12; comentários, docs e cabeçalhos dos CSVs em português.
- **Commit:** não faça commit sem o usuário pedir.

## Critérios de aceite

1. `docker compose exec -T app vendor/bin/phpunit` passa, incluindo o teste de ponta a ponta.
2. `php bin/evaluate` sobre o mini-dataset gera todos os arquivos do item 6, e cada VP/FP/FN aparece em `decisoes.csv`.
3. `docs/metodologia-avaliacao.md` tem: o formato do gabarito, as convenções adotadas (divisão por zero, ordem de
   atribuição, várias execuções) e as pendências "Formato do arquivo de ground truth" e "Script de cálculo automático"
   marcadas como resolvidas.

## Relatório final

Inclua: o que foi feito, os arquivos, as interpretações adotadas, a saída dos testes, um exemplo de `resumo.md` e as
perguntas em aberto.
