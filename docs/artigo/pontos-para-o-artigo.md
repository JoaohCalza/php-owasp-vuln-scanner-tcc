# Contexto para escrever o artigo do TCC

> Levantamento de 15/11/2026, depois da execução do experimento (`gabarito-v1`, commits `1a7a8cd` a `ae429f0`). Reúne,
> na ordem das seções do artigo, o que foi desenvolvido, como foi avaliado e o que os resultados mostram, com a fonte de
> cada número no repositório. Não é o texto do artigo: é o material para escrevê-lo. Os números vêm de
> `experimentos/metricas/gabarito-v1/` (resultado final) e `experimentos/metricas/gabarito-v1-sensibilidade/`.

## 0. Para o Claude: como usar este arquivo

Este arquivo existe para que uma sessão do Claude que vá ajudar a escrever o artigo tenha todo o contexto do TCC sem
precisar reconstruí-lo. Leia-o inteiro antes de escrever qualquer seção. Junto com ele, leia o `CLAUDE.md` da raiz.

**Fontes de verdade, se algo aqui parecer divergir:** números → `experimentos/metricas/gabarito-v1/resumo.md` (e
`gabarito-v1-sensibilidade/resumo.md`); regras de contagem e decisões → `docs/metodologia-avaliacao.md` (seção 7.10 para
o resultado final e a sensibilidade); escopo → `docs/escopo-vulnerabilidades.md`; algoritmo → `docs/arquitetura.md`;
prompt da IA → `experimentos/ia/prompts/v2/prompt.md`. Confira o número na fonte antes de pôr no texto.

**Regras que o texto do artigo precisa respeitar (decididas pelo usuário):**

1. **Resultado final fixo = regra estrita:** algoritmo F1 0,768, IA F1 0,952. A localização tolerante (IA F1 0,989)
   aparece **ao lado**, como análise de sensibilidade definida depois dos resultados, nunca como resultado principal.
2. **Não escrever "a IA ganhou em todos os recortes".** Houve empates (SARD, faixa P, severidade) e, na regra estrita, o
   algoritmo ficou à frente no DVWA. A frase certa: a IA igualou ou superou o algoritmo em todos os recortes, e a
   vantagem cresce com o tamanho e o fluxo entre arquivos.
3. **Citar o exemplo do erro de localização da IA** (seção 7, item 3): ela apontou onde o dado era montado na variável
   (`$html .= ...`), e não onde ele era usado de fato (o `echo`).
4. **As ameaças à validade da seção 8 são obrigatórias**, em especial familiaridade (projetos próprios gerados pelo mesmo
   modelo) e contaminação (projetos públicos). A conclusão vale para **este dataset**.
5. **Sem abordagem híbrida.** O foco é algoritmo x IA; a IA não faz parte da ferramenta. Reescrever as seções herdadas
   da proposta (seção 2 deste arquivo).
6. Deixar claro o que é **regra própria** e o que vem do Psalm e do PHPStan (seções 3.2 e 3.3).
7. Texto em **português**. Não inventar números, referências nem dados bibliográficos: o que não estiver aqui ou nas
   fontes, perguntar ao usuário.
8. Não alterar gabarito, saídas, métricas nem o prompt v2: estão congelados. O artigo descreve o que foi feito.

**Artigo em LaTeX (15/11/2026):** a primeira versão completa está em `docs/artigo/latex/artigo.tex`, no modelo da UPF
(classe `CC-EC_TF-TC.cls`, original em `C:\Users\joaoh\Downloads\Tcc`), com `references.bib` e o logo. O usuário
compila no **TeXPage** (não há LaTeX instalado no WSL). Padrão do modelo: duas colunas, corpo em 9 pt, **10 a 15
páginas** (meta: cerca de 11), Abstract e Resumo com até 180 palavras, 3 a 5 palavras-chave em ordem alfabética,
título em inglês obrigatório, legenda de tabela em cima e de figura embaixo, código como figura (`lstlisting`),
citação autor-ano (`\citep`, `\citet`), DOI e URL no campo `note` do `.bib` (nunca `url` ou `doi`), sites com data de
acesso. Gráficos em pgfplots dentro do `.tex`. Decidido pelo usuário: o orientador (Carlos A. L. Schaeffer) é o
segundo autor; a defesa é em **dezembro de 2026**; a entrega é em **PDF online** (por isso o papel carta da classe foi
mantido como no modelo).

**Referência corrigida:** a entrada "Sajadi, S., Kumar, R. e Patel, A. (2025)" da proposta estava errada. O trabalho real
é Sajadi, A. et al., "Do LLMs Consider Security? An Empirical Study on Responses to Programming Questions", Empirical
Software Engineering (Springer), DOI 10.1007/s10664-025-10658-6. Lin e Mohaisen (arXiv:2502.00064), Kaniewski et al.
(arXiv:2507.22659) e Sheng et al. (arXiv:2502.07049) foram conferidos e são citados como arXiv (o evento ou periódico
informado na proposta não foi confirmado).

## 1. Introdução e pergunta de pesquisa

- **Objetivo:** aplicação web que recebe um projeto PHP (.zip ou .rar) e devolve as vulnerabilidades detectáveis por
  análise estática, com arquivo, linha, categoria OWASP/CWE, severidade, confiança, recomendação e score de segurança.
- **Pergunta (aberta):** a IA atual, usada de forma independente, já alcançou ou superou um algoritmo de análise estática
  na detecção dessas vulnerabilidades? A comparação é **algoritmo x IA**, sem abordagem híbrida.
- **Hipótese testada:** a IA perde desempenho conforme o tamanho e a complexidade dos projetos crescem, principalmente no
  fluxo entre arquivos (Lin e Mohaisen, 2025; Kaniewski et al., 2025). O artigo aceita qualquer resultado.
- **Resposta encontrada (seção 7):** neste dataset, a IA superou o algoritmo, e a hipótese de degradação **não se
  confirmou para a IA**: quem degradou com o tamanho e com o fluxo entre arquivos foi o algoritmo.

## 2. Fundamentação: o que muda em relação à proposta

Base: [proposta-original.md](../proposta-original.md). Seções 2.1 a 2.6 e 2.8 continuam válidas.

| Seção da proposta | O que fazer |
|---|---|
| 2.7 Abordagens híbridas | **Reescrever.** O trabalho não é híbrido. Transformar em "Análise estática x LLMs: forças e limites de cada uma" |
| 2.9 (defesa do híbrido) | **Reescrever** no mesmo sentido |
| 3.2 Etapa 5, "Integração do módulo de IA" | **Remover.** A IA não faz parte da ferramenta: é a abordagem comparada |
| 3.3 Critério "qualidade das sugestões da IA" | **Remover.** As recomendações são pré-definidas por categoria, nas duas abordagens |
| 2.6 Perda de contexto | Manter, mas notar que a IA foi usada como **agente com ferramentas de leitura**, não com todo o código numa mensagem (seção 5): o limite de contexto deixou de excluir projetos grandes |
| React/MUI, Laravel, PostgreSQL da proposta | Atualizar para a stack real (seção 3.1) |

## 3. Solução desenvolvida (o algoritmo)

Fontes: [arquitetura.md](../arquitetura.md), [escopo-vulnerabilidades.md](../escopo-vulnerabilidades.md),
[formato-saida.md](../formato-saida.md).

### 3.1 Stack e arquitetura

| Item | Valor |
|---|---|
| Linguagem | PHP 8.3 (container: 8.3.36), sem framework; Composer + PSR-4 |
| Apoio ao fluxo (categorias 1 a 6) | **Psalm 6.20.1**, `--taint-analysis` |
| Apoio estrutural (categorias 7 e 8) | **PHPStan 2.3.2**, só com regras próprias (sem `level`) |
| Parser das regras próprias | **nikic/php-parser 5.9.0** |
| Web | Templates PHP no servidor + Bootstrap 5.3.3, PostgreSQL 16, Docker Compose (`app` + `db`) |
| Testes | PHPUnit 11.5.57, **640 testes** (35.182 asserções), todos passando no container |

- **Núcleo separado da interface:** o algoritmo (`src/`) é uma biblioteca que recebe uma pasta e devolve o JSON. A CLI
  (`bin/analyze`, usada nos experimentos) e a web (`public/`) chamam o **mesmo** pipeline, então o experimento mede
  exatamente o código que a interface usa.
- **Pipeline:** (1) extração segura do upload; (2) Psalm com regras próprias → fluxos; (3) PHPStan com regras próprias +
  leitor próprio de arquivos de configuração → credenciais e criptografia; (4) algoritmo próprio: normaliza, aplica
  whitelist e proteção parcial, mapeia CWE/OWASP, atribui severidade e confiança, remove duplicatas, anexa recomendações
  e calcula o score; (5) JSON no formato único.

### 3.2 O que é do Psalm e o que é regra própria (ponto central da "contribuição")

O Psalm é o **motor** de taint; o algoritmo próprio define **o que** ele procura e **como** o resultado é interpretado.

| Lacuna do Psalm (medida com fixtures) | Regra própria |
|---|---|
| `getallheaders()`, `php://input`, campos de `$_FILES`, chaves controláveis de `$_SERVER` e `filter_input()` não eram source | Plugin `src/Psalm/HttpInputSources.php`, com a regra do filtro do `filter_input` |
| `SQLite3::query/exec`, `PDO::query/exec/prepare`, `scandir`, `assert`, callbacks de `array_map`/`usort`/… não eram sink | Stubs `config/psalm/stubs/sinks.phpstub` e stubs de PDO/mysqli ligados |
| `mysqli_real_escape_string`, `escapeshellcmd`, `basename` em `include` apagavam o achado (proteção parcial virava "seguro") | Marcador de taint próprio `tcc_protecao_parcial` (`protections.phpstub`, `MysqliEscapeFlows`): o achado continua, com severidade −1 |
| `strip_tags`, `FILTER_SANITIZE_*`, `htmlspecialchars` com `ENT_COMPAT` tratados de forma inconsistente | Regras de proteção parcial e completa do escopo |
| `realpath` + verificação de prefixo não era entendido | `src/Rule/RealpathPrefixGuard.php` |
| Sinks fora do escopo (SSRF, LDAP, cabeçalho, desserialização…) e duplicatas por sink | `PsalmIssueMapper`: descarta e registra no log; um achado por sink |

Detalhe completo na tabela "O que foi complementado por regra própria" da [arquitetura](../arquitetura.md).

### 3.3 O que é do PHPStan e o que é regra própria

- O PHPStan entra pela **inferência de tipos**: resolve o valor que chega a um argumento (variável, constante,
  `define()` em outro arquivo, concatenação). Ex.: `$m = 'des-ecb'; openssl_encrypt($d, $m, ...)`.
- **Tudo o que é detecção é próprio:** quatro regras `PHPStan\Rules\Rule` (`HardcodedLiteralRule`, `FunctionCallRule`,
  `NewObjectRule`, `MethodCallRule`), as verificações de cada padrão (`src/PhpStan/Check/`), o vocabulário de nomes de
  segredo, marcadores e formatos conhecidos (`src/Rule/Secret/`) e o mapeador `PhpStanIssueMapper`.
- Arquivos de configuração (`.env`, `.ini`, `.yml`, `.json`, `config.php`): regra própria **sem** o PHPStan
  (`ConfigFileSecretsRule`, CWE-260).

### 3.4 Severidade, confiança, recomendações e score

- **Severidade base por categoria:** Crítica (SQLi, Command, Code, File Inclusion); Alta (XSS, Path Traversal,
  credencial, hash fraco de senha); Média (cifra/modo fraco, IV fixo). **Única regra de ajuste:** proteção parcial desce
  1 nível. Proteção correta ou whitelist (`in_array` estrito, `switch`/`match` literal, mapa fixo) → não reporta. Regex
  não conta como whitelist.
- **Confiança:** Alta (taint confirmado ou padrão inequívoco) / Média (heurística, ex.: credencial só pelo nome).
- **Recomendações:** pré-definidas por categoria (na criptografia, por subgrupo). Não há geração por IA.
- **Score (0 a 100):** `P = Σ peso(severidade) × peso(confiança)` com pesos 10/5/2/1 e ×1,0/×0,5;
  `score = round(100 × e^(−P/25))`. Exponencial para ainda diferenciar projetos muito vulneráveis; não normaliza pelo
  tamanho. O score não entra na comparação com a IA (a IA não o produz) e não afeta VP/FP/FN.

### 3.5 Segurança da própria ferramenta (vale citar)

- **O código enviado nunca é executado.** Psalm e PHPStan carregariam o `vendor/autoload.php` e o `psalm.xml`/
  `phpstan.neon` do projeto analisado, o que executaria código no servidor. Os runners rodam com raiz e diretório de
  trabalho em pastas temporárias **vazias** e configuração gerada pelo repositório; `TrapTest` prova com projetos-armadilha
  (e um teste de controle mostra que, do jeito ingênuo, as armadilhas disparam).
- **Extração segura (Zip Slip):** recusa `..` e caminho absoluto, limita tamanho e número de arquivos, ignora links
  simbólicos; o .rar é convertido em .zip pelo `bsdtar` e passa pela mesma extração.
- Um arquivo com erro de sintaxe não derruba a análise dos outros (o PHPStan descartaria o resultado inteiro).

## 4. Escopo

- **8 categorias, lista fechada** (OWASP Top 10:2025, mapeamento oficial por CWE): SQL Injection (89, A05), XSS refletido
  (79, A05), Command Injection (78, A05), Code Injection (94/95, A05), File Inclusion (98, A05), Path Traversal (22, A01),
  Credenciais hardcoded (798/259 A07; 260 A02; 321 A04), Criptografia insegura (327/326/916/759/329, A04).
- **Cobertura OWASP:** parcial em A01 (3/40 CWEs), A02 (1/16), A04 (6/32), A05 (8/37, foco) e A07 (2/36); A03, A06, A08,
  A09 e A10 não cobertas. Nenhuma categoria é coberta por completo (justificativa por categoria no escopo).
- **Sources:** só superglobais HTTP (sem second-order, `$argv`, `getenv`). Alvo: PHP puro 7.4+ e 8.x, sem frameworks.
- **Fora:** autorização, CSRF, sessão, SSRF, open redirect, XXE, desserialização, aleatoriedade, LDAP, XPath, CRLF.

## 5. Metodologia experimental

Fonte: [metodologia-avaliacao.md](../metodologia-avaliacao.md), [FONTES.md](../../experimentos/projetos/FONTES.md),
[experimentos/README.md](../../experimentos/README.md).

### 5.1 Dataset (42 projetos, 45.793 linhas PHP)

| Fonte | Projetos | Linhas | Origem e versão |
|---|---|---|---|
| NIST SARD, *PHP Vulnerability Test Suite* (#103) | 36 (27 vulneráveis, 9 seguros), 1 arquivo cada | 707 | Amostra estratificada por CWE com semente fixa; comentários e rótulos removidos |
| DVWA | 1 | 2.719 (43 arquivos) | Tag 2.5, commit `a96943dc`, GPL-3.0, recortado e neutralizado |
| OWASP Mutillidae II | 1 | 24.330 (92 arquivos) | Commit `126a1fdb` (2.12.8), GPL-3.0, recortado e neutralizado |
| Projetos próprios | 4 (P, M, G, G) | 493 / 3.397 / 6.264 / 7.883 | Gerados por agente Claude Opus 5.5 com fluxos de 1 a 5 saltos, iscas e proteções parciais |

- **Faixas:** P < 500 linhas (37 projetos), M 500–5.000 (2), G > 5.000 (3). O Mutillidae sozinho tem 53% das linhas.
- **Gabarito:** 221 itens (33 SQLi, 82 XSS, 27 Command, 11 Code, 14 Inclusion, 12 Path, 29 Credencial, 13 Cripto), **75
  com fluxo entre arquivos**, 105 casos seguros (iscas). Revisado por três revisores independentes e aprovado pelo
  usuário projeto a projeto; **congelado pela tag `gabarito-v1`** (commit `bc2b8f9`) antes de qualquer execução.
- **Validação posterior (15/11/2026):** 218 dos 221 itens foram confirmados por pelo menos uma abordagem (160 pelas
  duas); os 3 restantes foram conferidos no código. Nenhum FP das duas abordagens revelou vulnerabilidade faltante.
  Nenhum erro comprovado → gabarito sem correção.

### 5.2 Regras de contagem

- **Unidade:** um sink = um item (arquivo + linha do sink + categoria). Várias fontes no mesmo sink = 1 item.
- **Correspondência:** mesmo arquivo, mesma categoria, linha a ±3; atribuição um-para-um; duplicatas não contam;
  categoria errada = FP + FN.
- **Métricas:** precision, recall, F1, nº de FP e FN, por categoria, faixa, fonte e tipo de fluxo; concordância entre
  abordagens e de severidade.
- Severidade e confiança **não** afetam VP/FP/FN.

### 5.3 Execução do algoritmo

`bin/run-algorithm` no container (15/11/2026): 42 projetos, **0 falhas**, 198 achados, cerca de 150 s no total (de 2,5 s
por caso do SARD a 22 s no Mutillidae). Registro por projeto com commit, versões, duração e SHA-256 da saída
(`experimentos/registros/algoritmo/`).

### 5.4 Protocolo da IA (`ia-agente-v2`)

| Item | Valor |
|---|---|
| Modelo | **Claude Opus 5.5** (`claude-opus-5-5`), esforço `high` |
| Acesso | **Claude Code 2.1.325** como agente, pelo plano do claude.ai (sem API) |
| Ferramentas | Só `Read`, `Grep`, `Glob` (somente leitura), modo `dontAsk`, sem MCP, sem configurações do usuário, sem sessão salva |
| Entrada | Cópia isolada do projeto fora do repositório, com nome neutro (`projeto-<hash>`); o prompt traz a **lista** dos arquivos (caminho e nº de linhas), e o agente abre o que quiser |
| Isolamento | A IA nunca recebe saída do algoritmo, gabarito, mapeamentos, métricas nem o nome do projeto. Auditoria das 42 transcrições: nenhuma leitura fora da cópia, nenhuma permissão negada |
| Execuções | **1 por projeto**, até 3 tentativas se o formato vier errado (as 42 válidas na 1ª) |
| Custo e tempo | 19,2 min no total; equivalente a US$ 13,07 em preço de API (Mutillidae: 103 chamadas de ferramenta, 307 s, US$ 4,10) |
| Registro | Saída validada e texto bruto em `experimentos/saidas/ia/`, registro (hash do prompt, do config e do export) em `experimentos/registros/ia/`, transcrições completas em `~/tcc-ia/transcricoes/` (fora do git) |

**O prompt v2** ([prompt.md](../../experimentos/ia/prompts/v2/prompt.md), 182 linhas, SHA-256 `c3889d00…b06b`), igual
para os 42 projetos exceto a lista de arquivos:

1. **Papel e tarefa:** "analista de segurança de aplicações", revisão estática, acesso somente leitura, fluxo pode
   atravessar arquivos, resposta final só em JSON.
2. **Escopo:** as 8 categorias com CWE e OWASP; o que está fora "não deve ser reportado, mesmo que seja uma falha real".
3. **Fontes:** só entradas HTTP (as mesmas do algoritmo) e o que não é fonte.
4. **Sinks** de cada categoria de fluxo (as mesmas listas do algoritmo).
5. **Proteções:** sanitizers completos, proteção parcial e "qualquer outra validação: julgue você".
6. **Credenciais e criptografia:** as mesmas regras do algoritmo (nomes de segredo, senha de conexão, chave de
   `openssl_encrypt`, formatos conhecidos, descarte; hash de senha, cifra/modo, IV fixo).
7. **Severidade e confiança:** as mesmas do algoritmo.
8. **Linha:** um achado por sink, na linha do **sink**; credencial na linha do literal; cripto na linha da chamada.
9. **Formato:** o JSON único de [formato-saida.md](../formato-saida.md), com `projeto: "-"`.

Ponto para o texto: o prompt dá à IA **as mesmas regras de escopo, fontes, sinks, proteções e severidade** que o
algoritmo implementa. A comparação mede a capacidade de aplicar as regras, não de adivinhá-las. A única diferença
deliberada: nas validações fora das listas (regex, `in_array` frouxo, `is_numeric`) a IA julga, e o algoritmo reporta.

## 6. Resultados (resultado final: regra estrita)

**Decisão registrada (metodologia, seção 7.10):** o resultado final fixo é o da regra estrita; o tolerante entra ao lado,
como análise de sensibilidade.

| Abordagem | VP | FP | FN | Precision | Recall | **F1** |
|---|---|---|---|---|---|---|
| Algoritmo | 161 | 37 | 60 | 0,813 | 0,729 | **0,768** |
| IA | 217 | 18 | 4 | 0,923 | 0,982 | **0,952** |
| IA (localização tolerante) | 219 | 3 | 2 | 0,986 | 0,991 | 0,989 |

| Recorte (F1, ou recall no fluxo) | Algoritmo | IA | IA tolerante |
|---|---|---|---|
| Faixa P (37 projetos) | 1,000 | 1,000 | 1,000 |
| Faixa M (2) | 0,815 | 0,816 | 0,978 |
| Faixa G (3) | **0,658** | **0,988** | 0,988 |
| Recall mesmo arquivo (146 itens) | 0,822 | 1,000 | 1,000 |
| **Recall entre arquivos (75 itens)** | **0,547** | **0,947** | 0,973 |
| NIST SARD | 1,000 | 1,000 | 1,000 |
| DVWA | **0,727** | 0,698 | 0,960 |
| Mutillidae | 0,553 | 0,980 | 0,980 |
| Projetos próprios | 0,863 | 1,000 | 1,000 |

Por categoria (F1, estrita): SQLi 0,680 × 1,000; XSS 0,684 × 0,891; Command 0,739 × 1,000; Code 0,909 × 1,000; Inclusion
0,963 × 1,000; Path 0,833 × 1,000; Credencial 0,829 × 0,951; Cripto 0,960 × 1,000 (algoritmo × IA).

**Curva de degradação por projeto** (projetos de vários arquivos, F1 algoritmo × IA; melhor como gráfico de linhas × F1
do que por faixa, porque a faixa G tem só 3 projetos):

| Projeto | Linhas | Algoritmo | IA |
|---|---|---|---|
| proprio-p-01 | 493 | 1,000 | 1,000 |
| dvwa | 2.719 | 0,727 | 0,698 |
| proprio-m-01 | 3.397 | 0,919 | 1,000 |
| proprio-g-01 | 6.264 | 0,750 | 1,000 |
| proprio-g-02 | 7.883 | 0,848 | 1,000 |
| mutillidae | 24.330 | 0,553 | 0,980 |

**Concordância:** dos 221 itens, 160 achados pelas duas, 57 só pela IA, 1 só pelo algoritmo, 3 por nenhuma.
**Severidade:** 100% de concordância nos 160 itens que as duas acertaram.

## 7. Discussão: pontos importantes

1. **A IA igualou ou superou o algoritmo em todos os recortes**, com empates nos casos pequenos e sintéticos (SARD,
   faixa P) e na severidade. A vantagem cresce com o tamanho e com o fluxo entre arquivos. Única exceção: o DVWA na
   regra estrita (item 3). Não escrever "a IA ganhou em todos".
2. **A hipótese de degradação se inverteu.** A IA ficou estável (F1 ≥ 0,98 nos projetos grandes); o algoritmo caiu de
   1,000 (P) para 0,658 (G), e o recall dele entre arquivos (0,547) ficou bem abaixo do recall no mesmo arquivo (0,822).
   Explicação provável para a IA não degradar: como **agente**, ela lê os arquivos aos poucos e não depende de caber tudo
   na janela de contexto (diferente do cenário de Lin e Mohaisen, 2025).
3. **No DVWA a IA achou todas as falhas, mas errou a localização.** Dos 22 erros da IA na regra estrita, 17 são de
   localização: ela apontou a linha em que o dado é **montado na variável** (`$html .= "<pre>Hello {$name}</pre>"`) e
   não a do `echo` central que o imprime (`dvwaPage.inc.php` L380), que é o sink pela regra. Diagnóstico, fonte e
   correção estavam certos. Exemplo completo na metodologia, seção 7.10. Leitura: **o algoritmo aponta onde o dado é
   usado; a IA aponta onde está o defeito**, como um revisor humano.
4. **Erros da IA por tipo:** 17 de localização, 3 de escopo (segredos reais que as regras excluem: dois valores padrão
   de `getenv`, uma chave só em `openssl_decrypt`) e só **2 falhas reais de detecção** (Mutillidae V72 e V74, XSS pelo
   caminho de exceção, que o algoritmo também não achou).
5. **Por que o algoritmo perde fluxos entre arquivos:** não é bug (os padrões cobertos nos testes funcionam: função,
   método estático, objeto injetado com tipo, global antes de `include`). É limitação da taint analysis baseada em
   tipos: quando o tipo do objeto se perde, o Psalm não sabe qual método é chamado e o rastro some. Casos conferidos:
   objeto vindo de container (`app(CategoryRepository::class)` com retorno `mixed`, proprio-g-01) e objeto criado em
   outro arquivo e usado como global (`$sqlite_db_connection`, DVWA). Outros padrões pelo gabarito: variável definida no
   arquivo que inclui e usada no incluído (`$lPage` do Mutillidae), dado na mensagem de exceção, chamada dinâmica
   (NuSOAP com `call_user_func_array`), `extract()` em template. Já era limitação medida e documentada (arquitetura,
   "Limitações"). A IA lê pelo sentido: entende que `app(CategoryRepository::class)` devolve um repositório.
6. **FPs do algoritmo:** sobretudo saídas que não são XSS pelo escopo (respostas JSON, mensagem de erro do SGBD) e nomes
   confundidos com segredo (`$token = "userid:2"`, `'xsd:string'`), além das validações que ele não julga
   (`is_numeric` no DVWA).
7. **Onde o algoritmo é melhor ou igual:** determinismo (mesma entrada → mesma saída), custo (≈ 150 s locais × 19 min de
   agente e limite de uso do plano), casos sintéticos, severidade, aderência estrita ao escopo e à convenção de linha,
   execução sem enviar código a terceiros.
8. **Distorção da regra estrita a favor do algoritmo:** no V18 do DVWA, o algoritmo casou o sink certo com a origem
   errada (`$_COOKIE['security']`, validado por lista fixa); a regra estrita não olha a origem.

## 8. Ameaças à validade (seção obrigatória)

1. **Familiaridade:** os 4 projetos próprios foram gerados pelo mesmo modelo avaliado; a IA teve 100% neles.
2. **Contaminação:** SARD, DVWA e Mutillidae são públicos e provavelmente estão no treino do modelo; a IA teve 98% no
   Mutillidae. Mitigação parcial: neutralização e resultados por fonte. Generalização para código inédito **não foi
   testada** (seção 10).
3. **Variância da IA não medida:** uma execução por projeto.
4. **Ambiente da IA não controlado por completo:** o prompt de sistema do Claude Code e a versão servida do modelo podem
   mudar; por isso a versão da CLI e as transcrições foram guardadas. O agente escolhe o que ler: a entrada não é
   idêntica entre execuções.
5. **Revisores do gabarito do mesmo modelo avaliado** (a aprovação final foi do usuário).
6. **Dataset pequeno nas faixas M e G** (2 e 3 projetos) e dominado pelo Mutillidae (53% das linhas, 74 dos 221 itens, 55
   das 82 XSS): ler as métricas por fonte e por projeto, não só o total.
7. **Unidade "um sink = um item"** com saída centralizada (DVWA, `MySQLHandler` do Mutillidae): penaliza quem aponta o
   ponto de montagem; daí a análise de sensibilidade.
8. **Limitações do prompt v2:** não exemplificava o caso de HTML montado numa variável e impresso depois por um `echo`
   central; o "Descarte" não dizia explicitamente que o valor padrão do `getenv` também é descartado.
9. **Análise de sensibilidade definida depois dos resultados** (declarada assim; o resultado final é o estrito).

## 9. Limitações do algoritmo (lista para o artigo)

Da [arquitetura](../arquitetura.md), "Limitações (medidas)": objeto de tipo desconhecido (FN, a principal nos projetos
grandes); callback de `array_filter`; source só com chave literal; `php://input` lido por stream; `filter_input` só com
argumentos literais; validações que não são whitelist nem sanitizer (FP); proteção parcial reconhecida pelo nome; `realpath`
+ prefixo só nas formas listadas; `file_get_contents` com URL vira Path Traversal; contexto HTML não analisado; arquivo
com erro de sintaxe não é analisado (avisado). Do escopo: sem second-order, só XSS refletido, sem symlink/Zip Slip no Path
Traversal, credenciais por heurística de nome/formato, sem PRNG/TLS na criptografia.

## 10. Trabalhos futuros

- Teste com **vulnerabilidades divulgadas depois do corte de conhecimento do modelo** (jun/2026), em projeto PHP puro
  (candidatos: Piwigo, phpIPAM), medindo só recall, para separar desempenho de contaminação.
- Várias execuções da IA por projeto (variância) e outros modelos.
- No algoritmo: resolver o tipo de objetos de container (`app(X::class)` → `X`) e globais entre arquivos com plugin do
  Psalm; taint pela mensagem de exceção. **Não foi feito** para não ajustar o algoritmo ao conjunto de teste.
- Abordagem híbrida como trabalho futuro (não como premissa).

## 11. Reprodutibilidade (para a seção de metodologia ou apêndice)

| O quê | Onde |
|---|---|
| Gabarito congelado | tag `gabarito-v1` → commit `bc2b8f9` |
| Saídas, registros e métricas | commit `1a7a8cd` (execução), `2597db7` (sensibilidade e correção dos quase acertos), `a36b28a`/`ae429f0` (decisão do resultado final) |
| Comandos | `php bin/run-algorithm`; `bin/run-ai-agente --todos`; `php bin/evaluate --rotulo gabarito-v1`; `php bin/sensitivity` |
| Versões | PHP 8.3.36, Psalm 6.20.1, PHPStan 2.3.2, nikic/php-parser 5.9.0, Claude Code 2.1.325, `claude-opus-5-5` |
| Prompt | `experimentos/ia/prompts/v2/prompt.md`, SHA-256 `c3889d0058038175360f3cf638dcc0a9bbd9abd6a4007ee22f26d094eac9b06b` |
| Hashes de cada entrada das métricas | `experimentos/metricas/gabarito-v1/metricas.json` |

## 12. Referências a citar

Já na proposta: Chess e West (2007); Kaniewski et al. (2025); Lin e Mohaisen (2025); Livshits e Lam (2005); OWASP
Foundation (2025); PHPStan (2023); Pressman e Maxim (2020); Sajadi et al. (2025); Sheng et al. (2025); Sommerville (2019).

A acrescentar (conferir dados bibliográficos antes de usar):

- Psalm (Vimeo), documentação de *taint analysis*: https://psalm.dev/docs/security_analysis/
- NIST SARD, *PHP Vulnerability Test Suite* (test suite #103), Stivalet e Delaitre: https://samate.nist.gov/SARD/test-suites/103
- DVWA (Damn Vulnerable Web Application): https://github.com/digininja/DVWA
- OWASP Mutillidae II: https://github.com/webpwnized/mutillidae
- MITRE CWE: https://cwe.mitre.org/
- Anthropic, Claude Code (documentação): https://docs.claude.com/en/docs/claude-code
- Trabalhos recentes de LLM na detecção em PHP, para os relacionados: AutoVulnPHP/PHPVD (arXiv:2601.06177) e TaintRadar
  (arXiv:2607.16456)
