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

### TRABALHO EM ANDAMENTO (16/11/2026): bWAPP 2.2 entra no dataset — continuar daqui

**Decisão do usuário:** acrescentar um projeto grande e **inteiro** (sem recorte) com falhas documentadas, como projeto
**normal** do dataset (os resultados principais são recalculados com ele, rótulo novo `gabarito-v2`).

**Enquadramento (decidido pelo usuário em 16/11/2026):** o bWAPP é o **43º projeto do dataset, um projeto comum**,
apenas o **maior** (faixa G). Ele **não** é experimento complementar nem seção à parte. No artigo, no README, na
metodologia e nas tabelas, o dataset passa a ser descrito como **43 projetos**, com o bWAPP listado junto dos outros
(fonte "bWAPP"), **sem texto dizendo que ele foi adicionado depois**. O resultado final do artigo passa a ser o do
`gabarito-v2` (os números do `gabarito-v1` deixam de ser citados). O que garante a validade: o gabarito do bWAPP é
congelado (tag `gabarito-v2`) antes de rodar o algoritmo e a IA nele, e ele recebe exatamente o mesmo tratamento dos
outros 42 (mesmo algoritmo, mesmo prompt v2, mesma neutralização e mesmas regras de contagem). Escolhido o
**bWAPP 2.2** (app vulnerável de propósito, lista oficial de bugs; 199 arquivos, 57.435 linhas PHP pelo filtro do
projeto, 17 mil delas da biblioteca NuSOAP). Descartados: Piwigo 16.4.0 (só 2 falhas do escopo publicadas depois do
corte do modelo, gabarito incompleto), osCommerce 2.3.4 (gabarito incompleto) e projetos acima de 100 mil linhas.

**Já feito (não commitado):**
- `bin/prepare-bwapp`: baixa o commit `53bcfdd59c02dcfdbf79e218f0a99c54ff42d799` de github.com/raesene/bWAPP (pasta
  `app/`), confere o SHA-256 do conteúdo e gera a cópia **neutralizada** em `experimentos/projetos/bwapp/` (páginas
  renomeadas para `page_NNN.php`, funções/variáveis/títulos/textos que nomeiam a falha trocados, comentários removidos,
  **numeração de linhas preservada**). A licença é CC BY-NC-ND 4.0: a cópia neutralizada está no `.gitignore` e é
  sempre regenerada com `php bin/prepare-bwapp --forcar`. Mapeamento de cada mudança: `experimentos/mapeamentos/bwapp.json`
  (`paginas_renomeadas` converte o nome original no neutro).
- Revisão do gabarito por 6 subagentes, uma parte por categoria, em `experimentos/mapeamentos/bwapp-revisao/`
  (`INSTRUCOES.md` com as regras dadas, `xss-parte1/2/3.json`, `sql.json`, `cmd-code-file.json`, `cred-cripto.json`).
  **Os caminhos ali são os ORIGINAIS** (`sqli_11.php`); as linhas são as mesmas da cópia neutralizada. Totais brutos,
  antes das decisões abaixo: 91 itens (XSS 46, SQL 7, comando 4, código 2, inclusão 1, caminho 11, credencial 6,
  cripto 14), mais casos seguros, fora do escopo e dúvidas em cada arquivo.

**Decisões já tomadas para consolidar (mesmas regras do `gabarito-v1`):**

| Situação | Decisão |
|---|---|
| API `mysql_*` (removida no PHP 7) | **Revisado em 16/11/2026 pelo usuário:** portada para `mysqli_*` na mesma linha, como no SARD (`prepare-bwapp` passo 6, `porte_mysqli` no mapeamento). As páginas voltam a rodar no alvo; revisão em `bwapp-revisao/porte-mysqli.json`: +11 SQLi, +2 XSS (`hpp-2`/`xss_href-2` L189), 3 casos seguros |
| Path Traversal por `$_FILES['name']` (6 itens: `unrestricted_file_upload.php` 34/45/58/66, `functions_external.php` 304/382) | Caso seguro: o PHP já aplica basename ao `name` |
| `realpath` + contenção com `strpos(...) === false` (`restrict_folder_access.php`) | Caso seguro (limitação conhecida do algoritmo se ele acusar) |
| `in_array` sem `true` com strings não numéricas (`rlfi.php:167`) | Caso seguro (critério do DVWA) |
| Cópias `soap/class.*.php` que nenhum arquivo carrega (ex.: item em `soap/class.soap_server.php:300`) | Fora: código nunca executado |
| Respostas XML/JSON (`xss_ajax_1-2.php:79` etc.) | Fora (regra do Mutillidae) |
| `HTTP_HOST` como fonte (`sm_mitm_1.php:128`) | Item (o escopo lista `HTTP_*`) |
| Dado passando por `no_check()`/`xss_check_*` de `functions_external.php` | `entre_arquivos: true` |
| Credencial só em comparação; `$secret` que é mensagem (`top_security.php:24`) | Fora / caso seguro |
| `hash()`/sha com salt aplicado a senha (`insecure_crypt_storage_2.php:67`) | Item (o escopo conta `hash()` em senha) |
| Cabeçalho Host em `aim.php`, `hostheader_1.php`, `insuff_transp_layer_protect_1.php`, `htmli_current_url.php` | Item (o escopo lista `HTTP_*`; mesmo precedente do Mutillidae) |
| `directory_traversal_1.php:144` e `directory_traversal_2.php:151` (XSS só alcançado se `is_file`/`file_exists` der verdadeiro com o caminho do usuário) | **Pendente.** Recomendação: caso seguro, porque um caminho com marcação HTML não existe no disco e o sink não é alcançável com payload |

**Gabarito consolidado (16/11/2026):** `experimentos/gabaritos/bwapp.json`, gerado por
`experimentos/mapeamentos/bwapp-revisao/consolidar.py` com as decisões acima (a pendência dos dois XSS de travessia foi
resolvida pela recomendação: casos seguros). Depois do porte `mysqli`: **93 itens**: SQL 18, XSS 43, comando 4, código 2,
inclusão 1, caminho 5, credencial 6, cripto 14; 35 com fluxo entre arquivos; 95 casos seguros. Dataset: 43 projetos,
314 itens, 110 entre arquivos, 200 casos seguros, 103.228 linhas. Métricas gravadas pelo `bin/project-stats`:
199 arquivos, 57.435 linhas, faixa G. `php bin/validate-ground-truth`: 43 gabaritos, 0 erros (avisos de
`entre_arquivos` com origem no mesmo arquivo: fluxo por `functions_external.php`, como no Mutillidae). Amostra
conferida no código (um item de cada categoria e três de XSS). **Passos 1 e 2 abaixo: feitos.**

**Falta fazer, em ordem:**
1. ~~Ler as dúvidas restantes de cada JSON de `bwapp-revisao/` e consolidar tudo~~ (feito) em `experimentos/gabaritos/bwapp.json` (formato da metodologia, seção 6; ids `V1...`; fonte
   `bWAPP`; caminhos convertidos para os nomes neutralizados com `paginas_renomeadas`; observações sem citar nomes
   originais que entreguem a falha; incluir os casos seguros como `casos_seguros`). Conferir no código uma amostra de
   itens de cada categoria.
2. ~~(feito)~~ `php bin/prepare-bwapp --forcar` (se a pasta não existir), depois, no container:
   `php bin/project-stats experimentos/projetos/bwapp --gabarito experimentos/gabaritos/bwapp.json --gravar` e
   `php bin/validate-ground-truth`.
3. ~~(feito em 16/11/2026: FONTES.md seção 4; metodologia 5.2 com 43 projetos e os totais acima)~~ Documentar: seção "bWAPP" em `experimentos/projetos/FONTES.md` (origem, commit, hash, licença, neutralização) e a
   composição nova do dataset em `docs/metodologia-avaliacao.md` 5.2 (43 projetos).
4. Usuário revisa e aprova o gabarito; criar a tag `gabarito-v2` só com a autorização dele.
5. Rodar: `php bin/run-algorithm --projetos bwapp` (container) e, no host, com ambiente limpo,
   `env -i HOME="$HOME" PATH="$PATH" LANG=C.UTF-8 bin/run-ai-agente bwapp` (mesmo prompt v2, sem mudar nada). O Docker
   precisa estar ligado (`docker compose up -d`). Depois auditar a transcrição (nenhuma leitura fora da cópia isolada).
6. `php bin/evaluate --rotulo gabarito-v2`; revisar os FP da IA por erro de localização e refazer a análise de
   sensibilidade com o novo rótulo base; atualizar artigo (`docs/artigo/latex/`: dataset, todas as tabelas e números,
   figuras, ameaças), `docs/artigo/pontos-para-o-artigo.md`, README e esta seção.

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
