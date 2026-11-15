# TCC — Analisador de Segurança para Projetos PHP

Este repositório é o **Trabalho de Conclusão de Curso** de João Henrique Calza (matrícula 198069),
Ciência da Computação, Universidade de Passo Fundo (UPF). Orientador: Prof. Carlos A. L. Schaeffer.
Toda interação neste diretório é sobre este TCC. Responda em **português**, salvo pedido contrário.

A proposta entregue na disciplina anterior está em [docs/proposta-original.md](docs/proposta-original.md)
(fundamentação, tabelas de escopo e referências). **Ela está parcialmente desatualizada.** Veja
"Mudanças em relação à proposta" abaixo.

## Objetivo

Aplicação web em que o usuário envia um projeto PHP e recebe uma análise das vulnerabilidades
encontradas no código, com foco nas categorias do **OWASP** que podem ser detectadas por **análise estática**.

## Núcleo técnico

- **Algoritmo próprio** é o mecanismo principal de análise. Ele identifica e classifica vulnerabilidades,
  informa **arquivo e linha**, atribui **severidade** e associa **recomendações gerais de correção**
  pré-definidas para cada categoria.
- **Psalm** (apoio): rastreamento de fluxo de dados (taint analysis) para as vulnerabilidades de 1 a 6 da tabela abaixo.
- **PHPStan** (apoio): análise estrutural para as vulnerabilidades 7 e 8 (credenciais e criptografia).
- **Desafio central:** análise de projetos com **múltiplos arquivos**, rastreando o fluxo de dados entre
  arquivos (includes, classes, funções) e detectando vulnerabilidades que dependem dessa interação.
- **Score de segurança** por projeto (0 a 100), pela quantidade de achados, severidade e confiança:
  `score = round(100 × e^(−P/25))` (fórmula e pesos em [docs/escopo-vulnerabilidades.md](docs/escopo-vulnerabilidades.md),
  "Score de segurança").

### Escopo fechado (OWASP Top 10:2025, mapeamento oficial por CWE)

Detalhes completos (sinks, sanitizers, padrões, pendências) em
[docs/escopo-vulnerabilidades.md](docs/escopo-vulnerabilidades.md). **Esta é a fonte de verdade do escopo.**

| # | Vulnerabilidade | CWE | OWASP 2025 | Apoio | Sev. base |
|---|---|---|---|---|---|
| 1 | SQL Injection | 89 | A05 | Psalm `sql` | Crítica |
| 2 | XSS refletido | 79 | A05 | Psalm `html` | Alta |
| 3 | Command Injection | 78 | A05 | Psalm `shell` | Crítica |
| 4 | Code Injection (eval etc.) | 94/95 | A05 | Psalm `eval`/`callable` | Crítica |
| 5 | File Inclusion (LFI/RFI) | 98 | A05 | Psalm `include` | Crítica |
| 6 | Path Traversal | 22 | **A01** | Psalm `file` | Alta |
| 7 | Credenciais hardcoded (.php + configs) | 798/259 (config: 260; chave: 321) | **A07** (260 → A02; 321 → A04) | PHPStan + regra própria | Alta |
| 8 | Criptografia insegura (hash fraco de senha, algoritmo/modo fraco, IV fixo; a chave literal é da categoria 7, CWE-321) | 327/326/916/759/329 | A04 | PHPStan + regra própria | Média–Alta |

- Sources: somente superglobais HTTP (sem second-order, sem argv/env).
- Alvo: PHP puro (procedural e OO), versões 7.4+ e 8.x, sem suporte específico a frameworks.
- Severidade (Crítica/Alta/Média/Baixa): base por categoria; **proteção parcial desce 1 nível**; proteção correta ou
  whitelist (`in_array` estrito, `switch`/`match` literal, mapa fixo) → não reporta. Regex **não** conta como whitelist.
- Confiança: **Alta** (taint confirmado ou padrão inequívoco) / **Média** (heurística). Pesa no score.
- A severidade e a confiança **não** afetam VP/FP/FN, só o relatório e o score.
- **Cobertura OWASP:** parcial em A01 (3/40 CWEs), A02 (1/16), A04 (6/32), A05 (8/37, foco principal) e A07 (2/36).
  **Não coberta:** A03, A06, A08, A09, A10. Nenhuma categoria é coberta 100%.
- **Cobertura por vulnerabilidade:** completa em 3, 4 e 5; parcial em 1 (sem second-order), 2 (só refletido),
  6 (sem symlink/Zip Slip), 7 (heurística por nome/formato) e 8 (sem PRNG/TLS).
- Fora do escopo também: autorização, CSRF, sessão, SSRF, open redirect, XXE, desserialização, aleatoriedade insegura.

## Mudanças em relação à proposta

- **Sem Laravel e sem React/MUI.** A stack definida está em "Decisões de arquitetura" abaixo (PHP 8.3 sem framework,
  templates PHP + Bootstrap, PostgreSQL).
- **Sem módulo de IA dentro da ferramenta.** A IA não filtra falsos positivos, não classifica severidade e não gera
  sugestões. Tudo isso é feito pelo algoritmo, e as recomendações são pré-definidas por categoria.
- **O foco do trabalho é ALGORITMO x IA**, sem abordagem híbrida. A pergunta é **aberta**: estudar a
  **viabilidade** de a IA atual já ter alcançado ou superado o algoritmo de análise estática.
- **A análise de degradação da IA continua.** Medir se a IA perde desempenho conforme o tamanho e a complexidade
  dos projetos crescem, principalmente no fluxo entre múltiplos arquivos (base: Lin & Mohaisen, 2025; Kaniewski
  et al., 2025). Isso deixou de ser premissa para justificar o híbrido e passou a ser **hipótese testada**. O artigo
  deve aceitar qualquer um dos resultados: a IA degrada, ou a IA se mantém no nível do algoritmo ou acima dele.
- No artigo, reescrever as seções herdadas que defendem o modelo híbrido (2.7, 2.9, Etapa 5 da metodologia) e o
  critério "qualidade das sugestões da IA".

## Avaliação experimental (parte central do artigo)

1. Usar projetos/códigos com **vulnerabilidades previamente conhecidas** (ground truth).
2. Registrar **VP, FP e FN** do algoritmo.
3. Submeter os **mesmos** projetos a uma **IA usada de forma independente**, que lê o código diretamente,
   **sem** nenhum resultado do algoritmo estático. Protocolo usado (`ia-agente-v2`): agente Claude Code (Claude Opus 5.5,
   esforço `high`) só com `Read`/`Grep`/`Glob` numa cópia isolada de cada projeto (metodologia, seção 5.3).
4. Registrar VP, FP e FN da IA.
5. Comparar por **precision, recall, F1-Score**, número de FP e FN e número de acertos.
6. Avaliar o comportamento das duas abordagens conforme **tamanho e complexidade** crescem, principalmente
   com **fluxo de dados entre múltiplos arquivos**.
7. Discutir vantagens e limitações de cada abordagem.

**Escrita do artigo:** antes de ajudar com qualquer parte do artigo, leia
[docs/artigo/pontos-para-o-artigo.md](docs/artigo/pontos-para-o-artigo.md). Ele tem o contexto completo (solução,
metodologia, protocolo da IA, resultados, discussão, ameaças) e as regras do texto decididas pelo usuário (resultado
final = regra estrita; sensibilidade ao lado).

Regras de contagem (unidade = sink, arquivo + ±3 linhas + categoria, duplicatas, erro de categoria) em
[docs/metodologia-avaliacao.md](docs/metodologia-avaliacao.md).
Formato de saída **único** (JSON) para o algoritmo e a IA, com as 8 categorias em lista fechada, em
[docs/formato-saida.md](docs/formato-saida.md). O algoritmo deve sempre gerar exatamente esse formato.

Ao ajudar nos experimentos, mantenha as duas abordagens isoladas (a IA não pode ver a saída do algoritmo)
e use as mesmas categorias de vulnerabilidade nas duas.

## Cronograma

- **Setembro/2026:** fechar o escopo de vulnerabilidades, regras de detecção, critérios de severidade,
  arquitetura, estrutura inicial do backend/frontend, integração PHPStan + Psalm, início do módulo de análise
  (arquivo/linha/tipo), primeiros testes e critérios da comparação com IA.
- **Outubro/2026:** finalizar o módulo de análise, fluxo de dados, múltiplos arquivos, classificação e
  severidade, recomendações, interface de upload e resultados, score, dataset de teste, escolha do modelo de
  IA, metodologia de comparação e início do artigo (introdução, fundamentação, metodologia, solução).
- **Novembro/2026, 1ª quinzena:** experimentos (algoritmo e IA), métricas, comparação, primeira versão
  completa do artigo enviada ao professor até meados de novembro.
- **Novembro/2026, 2ª quinzena:** correções do artigo, ajustes finais na aplicação, slides e apresentação.

### Estado em 15/11/2026

- Aplicação, algoritmo (8 categorias) e avaliação prontos; 640 testes passando no container.
- Dataset de 42 projetos e 221 itens, **gabarito congelado** pela tag `gabarito-v1` (commit `bc2b8f9`).
- **Experimento executado:** algoritmo e IA nos 42 projetos; métricas em `experimentos/metricas/gabarito-v1/`
  (resultado final: algoritmo F1 0,768 × IA F1 0,952) e análise de sensibilidade em `gabarito-v1-sensibilidade/`.
  Saídas, métricas e sensibilidade conferidas como reprodutíveis (idênticas ao serem recalculadas).
- **Próximo passo:** escrever o artigo (atrasado em relação ao cronograma), a partir de
  [docs/artigo/pontos-para-o-artigo.md](docs/artigo/pontos-para-o-artigo.md).

## Diretrizes ao trabalhar neste projeto

- Priorize o que está no escopo acima. Se algo fugir do escopo, avise antes de implementar.
- A detecção deve ser do **algoritmo próprio**; PHPStan e Psalm são apoio, não a solução inteira.
  Deixe claro no código o que é regra própria e o que vem das ferramentas.
- Cada achado segue o [formato de saída](docs/formato-saida.md) (categoria, CWE, OWASP, arquivo, linha, severidade,
  confiança, origem, descrição, recomendação).
- Pense na reprodutibilidade dos experimentos (versões de ferramentas, dataset e prompts da IA registrados).
- O núcleo (`src/`) não pode depender de web nem de banco. Os experimentos rodam pela CLI.
- O código enviado pelo usuário **nunca é executado**. A extração do .zip/.rar deve ser segura (Zip Slip).

## Decisões de arquitetura

Detalhes em [docs/arquitetura.md](docs/arquitetura.md).

- **PHP 8.3 em tudo, sem framework** (Composer + PSR-4, `public/index.php` como roteador).
- **Frontend:** templates PHP renderizados no servidor, **Bootstrap 5.3** + tema próprio (escuro/claro), assets servidos localmente.
  Código só da web (banco, extração do .zip, views) fica em `app/` (namespace `App\`), fora do núcleo.
- **Banco:** PostgreSQL. **Ambiente:** Docker (`docker-compose`: `app` + `db`).
- **Envio:** upload de .zip ou .rar (o .rar é convertido em .zip pelo `bsdtar` e passa pela mesma extração segura). **Execução:** síncrona.
- **Núcleo separado:** `src/` (algoritmo) é chamado por `bin/analyze` (CLI, usada nos experimentos) e por `public/` (web).
- **Padrão de código:** classes, métodos, variáveis e arquivos em **inglês**, no padrão de mercado e PSR (ex.: `Analyzer`,
  `Finding`, `PsalmRunner`, `RuleInterface`, `Enum/Severity`). Comentários, docs e textos da interface ficam em
  **português**. Os valores do JSON de saída seguem o [formato de saída](docs/formato-saida.md) (em português).
- **Estrutura mínima:** só criar pasta nova quando houver arquivo para ela.
- Psalm (`--taint-analysis`) e PHPStan rodam como processo, com saída JSON. As regras próprias usam o nikic/php-parser.
