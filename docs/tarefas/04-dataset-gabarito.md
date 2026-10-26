# Tarefa 04 — Dataset de projetos e gabarito (ground truth)

## Seu papel

Você é um pesquisador em segurança de software. Vai montar o **conjunto de projetos PHP com vulnerabilidades
conhecidas** e o **gabarito** usado para medir o algoritmo e a IA no TCC. O artigo testa se a IA perde desempenho
conforme o tamanho e a complexidade crescem, principalmente no fluxo de dados entre vários arquivos. **A qualidade do
dataset define a validade de toda a conclusão.** Trabalhe com rigor metodológico e registre tudo.

## Leia antes de começar

1. `CLAUDE.md`.
2. `docs/escopo-vulnerabilidades.md`: o gabarito contém **só** o que está "dentro" do escopo.
3. `docs/metodologia-avaliacao.md`: unidade de contagem e linha do sink.
4. `docs/formato-saida.md`.
5. A tarefa 03 (`docs/tarefas/03-avaliacao-metricas.md`): formato do gabarito, estrutura de `experimentos/`,
   `bin/project-stats` e o validador do gabarito. Se a 03 ainda não estiver pronta, use o formato descrito nela e valide
   depois.

## Decisões ❓ (confirme com o usuário antes de montar o dataset)

Apresente uma proposta concreta (tabela com fontes, quantidades e faixas) e só siga após aprovação:

1. **Composição.** Recomendado: três fontes complementares.
   - **NIST SARD**, *PHP Vulnerability Test Suite*: casos de arquivo único com gabarito publicado, na faixa P. Faça
     uma amostra estratificada pelas CWEs do escopo (89, 79, 78, 94/95, 98, 22), com casos vulneráveis **e** seguros.
   - **DVWA**, com commit fixado: aplicação real pequena, na faixa P/M. Gabarito anotado manualmente só nos módulos e
     níveis do escopo.
   - **Projetos próprios** nas faixas P, M e G, com fluxos entre arquivos de profundidade crescente (1, 2 e 3+ saltos:
     função, classe, `include` com variável global, `include` aninhado). **São eles que testam a hipótese de degradação.**
2. **Quantidades e limites das faixas,** compatíveis com o prazo dos experimentos (1ª quinzena de novembro/2026) e com
   o custo de executar a IA.
3. **Quem revisa o gabarito.** Recomendado: o agente propõe, o usuário revisa e aprova projeto por projeto.

## Regras metodológicas (obrigatórias)

### 1. Neutralidade do código
O código entregue às duas abordagens **não pode conter dicas**. Remova ou renomeie:
- comentários que descrevam a falha (ex.: "unsafe sample", "SQL injection here", "CWE-89");
- nomes de arquivos, pastas, funções ou variáveis que revelem a resposta (ex.: `CWE_89__...php`, `$vulnerable`, `safe_`).

Os casos do SARD têm esse tipo de dica nos nomes e nos comentários. Para rastreabilidade, guarde o mapeamento entre o
nome original e o neutro em `experimentos/mapeamentos/<projeto>.json`, fora de `experimentos/projetos/`, que é a pasta
enviada às ferramentas.

### 2. Escopo estrito
Cada item do gabarito pertence a uma das 8 categorias e está "dentro" do escopo:
- sources só as superglobais HTTP do escopo;
- sem second-order e sem XSS armazenado;
- sem frameworks.

Vulnerabilidades reais fora do escopo **não** entram no gabarito. Liste-as em `observacoes` do projeto para a discussão
de FPs.

### 3. Linha do sink
Anote a linha do **sink** (onde o dado é usado), seguindo a metodologia. Nas categorias 7 e 8, anote a linha do literal
ou da chamada.

### 4. Casos seguros como iscas
Todo projeto próprio deve ter iscas que um analisador ingênuo reportaria: sanitizer correto, prepared statement,
whitelist reconhecida (`in_array` estrito, `match`, mapa fixo) e `md5` fora de contexto de senha. Inclua também
**proteção parcial**, que é vulnerável e entra no gabarito. Registre tudo em `casos_seguros`.

### 5. Gabarito antes dos resultados
- O gabarito fica pronto, revisado e **congelado** (tag git `gabarito-v1`, criada **pelo usuário**) **antes** de rodar
  o algoritmo ou a IA.
- Correções depois do congelamento só para erro comprovado. Cada uma é registrada em `gabaritos/CHANGELOG.md`
  (motivo, data, itens) e vale igualmente para as duas abordagens.

### 6. Realismo dos projetos próprios
- Estrutura plausível de aplicação PHP pura (páginas, `includes/`, classes, funções utilitárias, config), com código
  "de enchimento" funcional e não trivial.
- O tamanho cresce de verdade entre as faixas. Não vale duplicar arquivos.
- PHP 7.4+/8.x válido: rode `php -l` em todos os arquivos.
- **O código nunca é executado.**

### 7. Ameaças à validade
Escreva a seção em `docs/metodologia-avaliacao.md`. Inclua no mínimo:
- os projetos próprios foram gerados com ajuda de IA, o que pode favorecer ou prejudicar a IA avaliada;
- o SARD é sintético;
- o DVWA é conhecido publicamente e pode estar nos dados de treino dos modelos (contaminação);
- o tamanho limitado do dataset.

Para cada uma, descreva a mitigação adotada.

### 8. Licenças e versões
Registre a URL, a versão ou commit, a licença e o hash de cada fonte externa em `experimentos/projetos/FONTES.md`. Não
redistribua nada cuja licença não permita. Nesse caso, documente um script de download em vez de versionar o código.

## Entregáveis

1. `experimentos/projetos/<projeto>/` para cada projeto, com o código neutralizado.
2. `experimentos/gabaritos/<projeto>.json` no formato da tarefa 03, validado pelo validador dela, com `metricas`
   geradas pelo `bin/project-stats`.
3. `experimentos/projetos/FONTES.md` e o mapeamento de nomes originais → neutros.
4. Uma tabela-resumo do dataset em `experimentos/README.md`: projeto, fonte, faixa, arquivos, linhas, fluxos entre
   arquivos, itens por categoria e iscas.
5. A seção de ameaças à validade em `docs/metodologia-avaliacao.md`, e a pendência "Datasets com ground truth e faixas"
   marcada como resolvida.

## Restrições

- **Não rode** o algoritmo nem a IA sobre o dataset nesta tarefa. Isso evita ajustar o gabarito aos resultados.
- Não crie a tag `gabarito-v1` nem faça commit. Isso é do usuário, depois da revisão.
- Docs em português; nomes de projeto em minúsculas com hífen.

## Critérios de aceite

1. O usuário aprovou a composição (decisões ❓).
2. Todos os gabaritos passam no validador e em `php -l`.
3. Uma busca por `CWE`, `vulnerab`, `inject`, `unsafe`, `safe`, `xss`, `sqli` (case-insensitive) dentro de
   `experimentos/projetos/*/` não encontra dicas. Os falsos alarmes legítimos ficam listados e justificados.
4. Há pelo menos um projeto por faixa com fluxos entre arquivos de 1, 2 e 3+ saltos.

## Relatório final

Inclua: a composição final, a tabela-resumo, as decisões, as dúvidas de anotação (casos limítrofes e como foram
decididos) e o que o usuário precisa revisar antes de congelar.
