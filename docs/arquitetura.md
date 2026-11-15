# Arquitetura e stack

> Decidido em 01/10/2026.

## Stack

| Item | Decisão |
|---|---|
| Linguagem | **PHP 8.3** em tudo (núcleo, CLI, web) |
| Framework backend | **Nenhum.** Composer (autoload PSR-4) + `public/index.php` como roteador simples |
| Frontend | **Páginas PHP renderizadas no servidor** (templates PHP puro) com **Bootstrap 5.3.3** + Bootstrap Icons 1.11.3 e tema próprio "security console" (`public/assets/css/app.css`, escuro/claro). Fontes Inter e JetBrains Mono. Tudo servido de `public/assets/vendor/`, sem CDN (funciona sem internet na apresentação). Decidido em 26/10/2026 |
| Banco | **PostgreSQL** (via PDO `pgsql`) |
| Envio do projeto | **Upload de .zip ou .rar.** O PHP não lê RAR (a extensão PECL `rar` não compila no PHP 8.3), então o .rar é convertido em .zip pelo `bsdtar` (libarchive) e passa pela mesma extração segura. RAR com senha é recusado. Decidido em 26/10/2026 |
| Execução da análise | **Síncrona** (na própria requisição, com `set_time_limit` maior) |
| Ambiente | **Docker** (`docker-compose`: serviço `app` PHP 8.3 + serviço `db` PostgreSQL) |
| Ferramentas de apoio | **Psalm** (`--taint-analysis`) e **PHPStan**, instalados via Composer e executados como processo, com saída JSON |
| Parser para regras próprias | **nikic/php-parser** (AST) |
| Consulta à IA (só nos experimentos) | **Agente Claude Code** (Claude Opus 5.5, esforço `high`, só `Read`/`Grep`/`Glob`) numa cópia isolada do projeto, pelo plano do claude.ai, uma execução por projeto (`bin/run-ai-agente`, protocolo `ia-agente-v2`, revisão de 14/11/2026). Não há cliente de API, SDK nem chave. Não faz parte do algoritmo nem da web. Antes: consulta manual pelo chat (27/10/2026), não usada (metodologia, seção 5.3) |

## Princípio central: núcleo separado da interface

O **algoritmo é uma biblioteca** (`src/`) que não sabe nada de web nem de banco. Ele recebe uma pasta e devolve o
resultado no [formato de saída](formato-saida.md). Quem o chama:

- **CLI** (`bin/analyze`): usada nos **experimentos**. Roda em lote, é reproduzível e não depende do banco.
- **Web** (`public/`): upload, histórico e relatório. Salva o resultado no PostgreSQL.

Assim os experimentos medem exatamente o mesmo código que a interface usa.

## Estrutura de pastas

Código em inglês (padrão de mercado e PSR). Comentários e documentação em português.
Estrutura mínima: pastas novas só são criadas quando houver arquivo para elas.

```
TCC/
├── Dockerfile, docker-compose.yml, composer.json, .env
├── bin/analyze              CLI: php bin/analyze [--debug] <pasta> > resultado.json
├── bin/project-stats, bin/validate-ground-truth, bin/run-algorithm, bin/run-ai, bin/evaluate
│                            CLI dos experimentos (métricas do projeto, gabarito, lote do algoritmo, export/import da IA, métricas do artigo)
├── config/                  psalm.xml e phpstan.neon (modelos da configuração gerada para cada projeto analisado)
│   └── psalm/stubs/         regras PRÓPRIAS executadas pelo motor do Psalm (sinks, sanitizers, proteções parciais)
├── database/schema.sql      tabelas do PostgreSQL
├── docs/
├── experimentos/            projetos de teste, gabaritos, config e prompts da IA, respostas da IA, métricas (estrutura no README da pasta)
├── app/                     WEB (namespace App\): banco, repositório, extração segura do .zip, helpers das views
├── public/index.php         WEB: entrada/roteador
├── public/assets/          CSS/JS próprios e bibliotecas (Bootstrap, ícones, fontes)
├── src/                     NÚCLEO (algoritmo)
│   ├── Analyzer.php         orquestra o pipeline (Analyzer::create() monta o mesmo pipeline para a CLI e a web)
│   ├── Finding.php          um achado
│   ├── Location.php         arquivo + linha
│   ├── AnalysisResult.php   lista de achados (ordem determinística) + JSON de saída + saída bruta das ferramentas
│   ├── ProjectFiles.php     filtro de arquivos comum ao upload, ao algoritmo e à entrada da IA; regra das linhas
│   ├── Recommendation.php   recomendações pré-definidas (por categoria e por subgrupo da criptografia)
│   ├── DebugLog.php         o que foi descartado/ajustado e por quê (CLI: --debug)
│   ├── Enum/                Category, Severity, Confidence, Detector, CryptoSubgroup
│   ├── Tool/                ToolInterface + runners (apoio: só executam) e mapeadores PRÓPRIOS (PsalmIssueMapper, PhpStanIssueMapper)
│   ├── Psalm/               plugin PRÓPRIO executado dentro do Psalm (sources HTTP, mysqli::real_escape_string)
│   ├── PhpStan/             regras PRÓPRIAS executadas dentro do PHPStan (categorias 7 e 8): Rule/, Check/, leitura sintática do .php
│   ├── Ast/                 leitura de PHP como árvore (php-parser) para as regras próprias; verificação de sintaxe
│   ├── Rule/                RuleInterface + regras PRÓPRIAS: RealpathPrefixGuard, ConfigFileSecretsRule (arquivos de configuração),
│   │                        Secret/ (nomes de segredo, marcadores, formatos conhecidos) e Config/ (leitores de .env, .ini, .yml, .json)
│   └── Evaluation/          AVALIAÇÃO dos experimentos (gabarito, matching, métricas): NÃO faz parte do algoritmo
│       │                    e não importa Analyzer, Tool nem Rule (docs/metodologia-avaliacao.md, seções 6 e 7)
│       └── Ai/              CONSULTA MANUAL DA IA (bin/run-ai): prompt versionado, exportação do projeto para colar no chat do
│                            claude.ai, importação e validação da resposta, registros (metodologia, seção 5.4). Sem cliente de API.
│                            A exportação só lê projetos/ e ia/; nada do algoritmo, do gabarito ou do nome do projeto chega à IA
├── storage/uploads/         projetos enviados (temporários)
├── tests/                   PHPUnit: Unit/ (rápidos), Integration/ (grupos "psalm" e "phpstan"), Support/, Fixtures/ (projetos de teste)
└── views/                   layout, upload, report, history, error
```

## Pipeline de análise

1. **Entrada:** o .zip (ou o .rar, depois de convertido em .zip) é extraído de forma segura para `storage/uploads/` (proteção contra Zip Slip: rejeitar entradas com `..`
   ou caminho absoluto, limitar tamanho e número de arquivos, aceitar só o que é necessário). Entram arquivos PHP
   (`.php`, `.phtml`, `.inc`) e os de configuração que o algoritmo lê (`.env` e `.env.*`, `.ini`, `.yml`/`.yaml` e
   `.json`), pelo filtro comum `src/ProjectFiles.php`, o mesmo da entrada da IA. `.xml`, `.neon` e `.conf` ficam de fora
   (decisão de 27/10/2026): assim o `psalm.xml` e o `phpstan.neon` de um upload nem chegam ao disco.
   **O código enviado nunca é executado.**
2. **Psalm `--taint-analysis`** → fluxos source→sink (categorias 1 a 6), inclusive entre arquivos. O Psalm roda com
   as regras próprias (stubs e plugin) e a saída bruta é interpretada pelo `PsalmIssueMapper` (algoritmo próprio).
   Detalhes e números em "Cobertura medida do Psalm", abaixo.
3. **PHPStan** com as **regras próprias** (categorias 7 e 8 em arquivos `.php`; a saída bruta é interpretada pelo
   `PhpStanIssueMapper`) e o **scanner de arquivos de configuração** (`.env`, `.ini`, `.yml`, `.json`, `config.php`; regra
   própria sem o PHPStan). Detalhes em "PHPStan e as regras das categorias 7 e 8", abaixo.
4. **Algoritmo próprio** → normaliza tudo para o formato comum, aplica whitelist e proteção parcial, mapeia
   CWE/OWASP, atribui severidade e confiança, remove duplicatas, anexa recomendações e calcula o score.
5. **Saída:** JSON no [formato de saída](formato-saida.md). A web grava no banco; a CLI imprime.

## Banco

Decidido em 02/10/2026: **só 2 tabelas** (`database/schema.sql`).
- **Sem usuários/login** (uso aberto).
- **Dados dos experimentos** (gabaritos, respostas da IA, VP/FP/FN, métricas) ficam em **arquivos JSON/CSV** em
  `experimentos/`, versionados no git, e não no banco.

| Tabela | Conteúdo |
|---|---|
| `analises` | Uma por projeto enviado: status/erro, duração, score, **métricas do projeto** (total de arquivos, total de linhas, fluxos entre arquivos), versões das ferramentas, **saída bruta do Psalm e do PHPStan** (`jsonb`, para auditoria) e resultado final (`jsonb`) |
| `achados` | Uma por vulnerabilidade: categoria, CWE, OWASP, arquivo, linha, severidade, confiança, **detector** (`PSALM` / `PHPSTAN` / `REGRA_PROPRIA`), origem, descrição, recomendação |

Para mudar o schema durante o desenvolvimento: `docker compose down -v && docker compose up` (recria o banco).

## Telas (mínimo)

1. Upload do .zip
2. Histórico de análises
3. Relatório: score, resumo por categoria e severidade, lista de achados (arquivo:linha, descrição, recomendação, origem)

## Cobertura medida do Psalm

> Medido em 27/10/2026 (tarefa 01) com o Psalm 6.20.1 do `composer.lock`, no container (PHP 8.3). Cada afirmação
> abaixo tem um projeto de teste em `tests/Fixtures/<caso>` com o resultado esperado (`expected.json`), conferido por
> `vendor/bin/phpunit` (grupo `psalm`).

### Execução segura (o código analisado nunca roda nem configura a ferramenta)

O Psalm faz `require_once` de `<root>/<vendor-dir>/autoload.php` (com o `vendor-dir` lido do `composer.json` do root)
e de `dirname(<root>, 2)/autoload.php`, e usa o `psalm.xml` (com `autoloader` e plugins) que encontrar no root. Com o
`--root` na pasta do projeto, um projeto malicioso executaria código no servidor. Por isso o `PsalmRunner`:

- usa como `--root` uma pasta temporária **vazia** (`<tmp>/tcc-psalm-<aleatório>/root/empty`), e o projeto entra só em
  `<projectFiles>`, pelo caminho absoluto;
- gera a config a partir de `config/psalm.xml` na pasta temporária (nunca a do projeto), com stubs e plugin só deste
  repositório, roda com o diretório de trabalho fora do projeto e apaga tudo no final;
- roda o `--version` a partir da raiz deste repositório (o Psalm carrega os autoloaders antes de tratar a opção).

`tests/Integration/TrapTest.php` prova isso com três armadilhas (`tests/Fixtures/trap`: `vendor/autoload.php`,
`vendor-dir` customizado no `composer.json`, `psalm.xml` com `autoloader` e plugin), pela CLI e pelo caminho da web
(.zip → `ZipExtractor` → `Analyzer`). Um teste de controle mostra que, do jeito ingênuo, as armadilhas disparam.

Outras escolhas da config: `phpVersion="8.3"` (com 7.4, arquivos com sintaxe de PHP 8 eram descartados em silêncio;
o parser do PHP 8 lê o código 7.4), `threads="1"` (determinismo), extensões `.php`, `.phtml` e `.inc` e pastas
`vendor/`, `node_modules/` e `.git/` ignoradas em qualquer nível (o mesmo filtro do `app/ZipExtractor.php`).

### O que o Psalm já cobria

| Item | Cobertura nativa do Psalm |
|---|---|
| Sources | `$_GET`, `$_POST`, `$_COOKIE`, `$_REQUEST` (`getenv()`, `$argv` e `$_ENV` não são source, como o escopo pede) |
| Sinks SQL | `mysqli_query`, `mysqli_multi_query`, `mysqli_real_query`, `mysqli::query/multi_query/real_query/prepare`, `pg_query`, `pg_send_query` |
| Sinks XSS | `echo`, `print`, `<?=`, `exit`/`die`, `printf`, `vprintf`, `print_r`, `var_dump` |
| Sinks de comando | `exec`, `system`, `shell_exec`, `passthru`, `popen`, `proc_open`, `pcntl_exec`, crase |
| Sinks de código | `eval`, `call_user_func`, `call_user_func_array`, `$func()` |
| Sinks de inclusão | `include`, `include_once`, `require`, `require_once` |
| Sinks de arquivo | `fopen`, `file`, `file_get_contents`, `file_put_contents`, `readfile`, `unlink`, `copy`, `rename`, `mkdir`, `rmdir`, `highlight_file`, `show_source`, `move_uploaded_file` |
| Sanitizers completos | prepared statement com bind, casts `(int)`/`(float)`, `intval`, `escapeshellarg`, `htmlspecialchars`/`htmlentities` com `ENT_QUOTES` |
| Whitelist | `in_array(..., true)` com array literal, `switch`/`match` com literais e mapa fixo não são reportados **em todas as categorias de fluxo, de 1 a 6** (`tests/Fixtures/whitelist/todas-categorias.php`, conferido por `WhitelistCategoriesTest`); `in_array` sem `true` e `preg_match` são reportados (limitação conhecida, possível FP) |
| Fluxo entre arquivos | função e método estático em outro arquivo, método de instância com objeto injetado (propriedade tipada), variável global antes de `include`, `include` aninhado em 2 níveis, objeto criado num arquivo de config carregado com `require_once` (`mysqli` e `PDO`) |

### O que foi complementado por regra própria

| Lacuna do Psalm | Regra própria | Onde |
|---|---|---|
| `getallheaders()`, `apache_request_headers()`, `file_get_contents('php://input')`, `$_FILES[...]['name'/'type'/'full_path']` e `$_SERVER` com chave controlável (`HTTP_*`, `REQUEST_URI`, `QUERY_STRING`, `PHP_SELF`, `PATH_INFO`) não eram source | Source criada no ponto do acesso (a origem do achado aponta para a linha certa). `DOCUMENT_ROOT`, `REMOTE_ADDR`, `tmp_name`, `size` etc. continuam fora | `src/Psalm/HttpInputSources.php` |
| `filter_input()` não era source (decisão 3 de 27/10/2026) | Source como a superglobal que lê: `INPUT_GET`, `INPUT_POST` e `INPUT_COOKIE`; `INPUT_SERVER` só nas chaves controláveis; `INPUT_ENV` nunca. O filtro segue a regra do `filter_var`: sem filtro, `FILTER_DEFAULT` e `FILTER_UNSAFE_RAW` dão o dado bruto; `FILTER_VALIDATE_INT/FLOAT/BOOLEAN` e `FILTER_SANITIZE_NUMBER_*` neutralizam (não há source); os demais `FILTER_SANITIZE_*` tiram só "html" (XSS parcial). Um teste confere que plugin e stub usam a mesma regra | `src/Psalm/HttpInputSources.php` |
| `scandir`, `opendir`, `is_file`, `file_exists` não eram sink; `move_uploaded_file` marcava também a origem | Sinks acrescentados; em `move_uploaded_file`, só o destino | `config/psalm/stubs/sinks.phpstub` |
| `PDO::query/exec/prepare` não eram sink; `mysqli_stmt::prepare`, `new mysqli_stmt($conexao, $consulta)` e `mysqli::execute_query` também não, porque o PHP do container não tem a extensão mysqli e o Psalm não conhecia essas classes | Stubs de PDO e de mysqli do próprio Psalm ligados (`enableExtensions`); o resultado deixa de depender das extensões instaladas no ambiente | `config/psalm.xml` |
| `SQLite3::query/exec`, `sqlite_query`, `assert`, `create_function`, callbacks de `array_map`, `usort`, `uasort`, `uksort`, `array_walk`, `array_walk_recursive`, `array_reduce` não eram sink | Sinks acrescentados | `sinks.phpstub` |
| `mysqli_real_escape_string` (e o apelido `mysqli_escape_string`), `escapeshellcmd` e `basename` em `include` apagavam o achado; `addslashes` e `PDO::quote` não deixavam sinal | O dado passa (`@psalm-flow`) com o tipo de taint marcador `tcc_protecao_parcial`, que impede o caminho protegido de se fundir com um caminho sem proteção. O mapeador desce a severidade 1 nível só se **todos** os caminhos até o sink tiverem proteção parcial da categoria. `basename` continua sanitizer completo de Path Traversal | `config/psalm/stubs/protections.phpstub`, `PsalmIssueMapper` |
| `$mysqli->real_escape_string()` / `escape_string()`: o stub do Psalm os trata como sanitizer completo, e métodos redeclarados em stub acumulam os escapes | Caminho paralelo no grafo, com o mesmo marcador | `src/Psalm/MysqliEscapeFlows.php` |
| `strip_tags` gerava só `TaintedTextWithQuotes`; `filter_var` com `FILTER_SANITIZE_*` era reportado sem sinal; `htmlspecialchars` com `ENT_COMPAT` era reportado | XSS com só `TaintedTextWithQuotes` no sink (sem `TaintedHtml`) = proteção parcial (−1). Os `FILTER_SANITIZE_*` passam a remover só "html", menos `NUMBER_INT`/`NUMBER_FLOAT`, que continuam sanitizer completo como no Psalm (decisão 1 de 27/10/2026, igual ao cast numérico). `htmlspecialchars`/`htmlentities` são sanitizer completo com quaisquer flags. `printf`, `vprintf`, `print_r` e `var_dump` passam a verificar também "has_quotes" | `protections.phpstub`, `sinks.phpstub`, `PsalmIssueMapper` |
| `echo` sujo gerava `TaintedHtml` e `TaintedTextWithQuotes` | Um achado por sink (categoria + arquivo + linha) | `PsalmIssueMapper` |
| `include` sujo e Path Traversal na mesma linha | Fica só o `FILE_INCLUSION` | `PsalmIssueMapper` |
| realpath + verificação de prefixo (sanitizer do escopo) não é entendido | Achado descartado quando o argumento do sink recebeu `realpath()` e está dentro de `if (str_starts_with(...))`/`strpos(...) === 0` ou depois de um `if` negado que sai do fluxo | `src/Rule/RealpathPrefixGuard.php` |
| `print_r($x, true)` e `var_export($x, true)` eram reportados, mas não imprimem | Descartados | `PsalmIssueMapper` |
| Sinks fora do escopo: `link`/`symlink` (CWE-59/61), `new $classe`, `ReflectionClass`/`ReflectionFunction`, `fetchObject`/`fetch_object` (CWE-470); tipos `TaintedHeader`, `TaintedCookie`, `TaintedSSRF`, `TaintedUnserialize`, `TaintedLdap`, `TaintedSleep`, `TaintedExtract` etc. | Descartados e registrados no log de depuração (`bin/analyze --debug`) | `PsalmIssueMapper` |
| Arquivo com erro de sintaxe é ignorado pelo Psalm sem aviso | Aviso no stderr da CLI e no log | `src/Ast/SyntaxCheck.php` |

Sinks nativos do Psalm que não estavam nas listas detalhadas do escopo foram mantidos e incorporados a elas (decisão 2
de 27/10/2026, `tests/Fixtures/extra-sinks`): `mysqli_prepare`, `mysqli_stmt::prepare`, `mysqli_stmt_prepare`,
`new mysqli_stmt($conexao, $consulta)`, `mysqli::execute_query`, `mysqli_execute_query`, `pg_exec`, `pg_prepare`,
`pg_query_params`, `pg_send_prepare`, `pg_send_query_params`, `pg_put_line` (SQL, sempre no argumento da consulta);
`parse_ini_file`, `chown`, `lchown`, `tempnam`, `php_strip_whitespace` (arquivo); `var_export` sem retorno (saída);
`forward_static_call`, `forward_static_call_array`, `register_shutdown_function`, `register_tick_function` (chamada
dinâmica). `new mysqli_stmt(...)` e `execute_query` vieram com o stub de mysqli do Psalm e seguem a mesma regra da
decisão (sinks nativos de consulta SQL).

### Limitações (medidas)

| Limitação | Exemplo | Efeito |
|---|---|---|
| Objeto de tipo desconhecido: o Psalm não sabe qual é o método e perde sink e proteção | `function consultar($db, $f) { $db->query("... '$f'"); }` (parâmetro ou propriedade sem tipo) | FN |
| Callback de `array_filter` (o Psalm fornece os parâmetros dela por um provider interno, que ignora o stub) | `array_filter($lista, $_GET['cb']);` | FN |
| Source só com chave literal e no acesso direto | `$k = 'HTTP_X'; echo $_SERVER[$k];` · `$f = $_FILES['foto']; echo $f['name'];` | FN |
| Corpo da requisição lido por stream | `$h = fopen('php://input', 'r'); echo fread($h, 100);` | FN |
| `filter_input()` só com tipo de entrada, chave de `INPUT_SERVER` e filtro literais ou constantes; `filter_input_array()` não é source | `filter_input($tipo, 'q')` · `filter_input(INPUT_SERVER, $chave)` · `filter_input_array(INPUT_POST)` | FN |
| Validações que não são whitelist nem sanitizer não são reconhecidas | `if (ctype_digit($id)) { mysqli_query($c, "... = $id"); }` · `is_numeric` · regex (escopo) | FP |
| Proteção parcial é reconhecida pelo nome no caminho, mesmo se desfeita depois | `stripslashes(mysqli_real_escape_string($c, $x))` sai como parcial | severidade menor |
| `realpath` + prefixo só nas formas listadas; não confere reatribuição entre a verificação e o sink | `if (substr($c, 0, 9) === '/var/www/') readfile($c);` continua reportado | FP |
| `file_get_contents` com URL é sink de arquivo no Psalm | `file_get_contents('https://api/?q=' . urlencode($_GET['q']))` vira Path Traversal | FP |
| Contexto HTML não é analisado (escopo) | `strip_tags` dentro de atributo sai como parcial (Média) | severidade |
| Arquivo com erro de sintaxe não é analisado | o aviso aparece no stderr | FN avisado |
| Vários caminhos até o mesmo sink viram um achado, com uma origem só (a de um caminho sem proteção, se houver) | — | por desenho (um achado por sink) |

O plugin usa classes internas do Psalm (`Psalm\Internal\...`); por isso depende da versão fixada no `composer.lock`
(6.20.1). Os testes de integração quebram se o comportamento mudar numa atualização.

## PHPStan e as regras das categorias 7 e 8

> Implementado em 27/10/2026 (tarefa 02) com o PHPStan 2.3.2 do `composer.lock`, no container (PHP 8.3). Cada afirmação
> abaixo tem teste: `tests/Unit` (sem o PHPStan) e `tests/Integration` (`StructuralCasesTest`, `TrapTest`, `SmokeTest`,
> grupo `phpstan`). Os padrões e os limites da detecção estão em [escopo-vulnerabilidades.md](escopo-vulnerabilidades.md),
> seções 7 e 8.

### Quem faz o quê

| Parte | Onde | O que é |
|---|---|---|
| Parser, reflexão e **inferência de tipos** do PHPStan (resolve o valor de variáveis, constantes, constantes de classe, `define()` e concatenações) | `vendor/phpstan` | ferramenta de **apoio** |
| Regras `PHPStan\Rules\Rule` (`HardcodedLiteralRule`, `FunctionCallRule`, `NewObjectRule`, `MethodCallRule`) e os testes de cada padrão (`Check/`) | `src/PhpStan/Rule/`, `src/PhpStan/Check/` | **regra própria**, executada pelo motor do PHPStan. O detector exibido é `PHPSTAN` |
| Leitura sintática do `.php`: nomes de segredo, formatos, contexto de senha e índice de definições (`SourceScanner`, `FileFacts`) | `src/PhpStan/` | regra própria |
| Vocabulário: nomes de segredo, marcadores e formatos conhecidos (um só lugar) | `src/Rule/Secret/` | regra própria |
| Mapeador: erro do PHPStan → achado (descrição em português, recomendação, combinação de evidências do mesmo sink) | `src/Tool/PhpStanIssueMapper.php` | algoritmo próprio |
| Arquivos de configuração (`.env`, `.ini`, `.yml`, `.json`, `config.php`) | `src/Rule/ConfigFileSecretsRule.php`, `src/Rule/Config/` | regra própria **sem** o PHPStan (detector `REGRA_PROPRIA`, CWE-260) |

### Como as regras usam o PHPStan

- **`HardcodedLiteralRule`** (`FileNode`, o primeiro nó de cada arquivo): entrega as ocorrências da leitura sintática do
  arquivo (literal com nome de segredo, literal em formato conhecido). Não precisa de tipos.
- **`FunctionCallRule`** (`FuncCall`): `md5`, `sha1`, `hash` e `crypt` (hash fraco de senha); `openssl_encrypt`,
  `openssl_decrypt` e `openssl_public_encrypt` (cifra, IV, padding RSA e chave); `mcrypt_*`; `mysqli_connect`,
  `mysqli_real_connect`, `pg_connect` e `pg_pconnect` (senha de conexão; `mysql_connect` fica fora, porque não existe no
  PHP 7.4+). **Usa `$scope->getType()`** nos argumentos: `$m = 'des-ecb'; openssl_encrypt($d, $m, ...)`,
  `self::CIPHER`, `define('KEY', '...')` em outro arquivo e `str_repeat("\0", 16)` chegam como `ConstantStringType`.
- **`NewObjectRule`** (`New_`): `new PDO(...)` e `new mysqli(...)`, com o mesmo tratamento dos argumentos.
- **`MethodCallRule`** (`MethodCall`): `$mysqli->real_connect(...)`, a forma orientada a objetos de `mysqli_real_connect`.
  Usa o tipo do objeto: só vale quando ele é um `mysqli` ou subclasse (inclusive `mysqli|false`, o que `mysqli_init()`
  devolve); `$outro->real_connect(...)` de outra classe não é reportado.
- O PHPStan diz **qual é o valor** que chega ao argumento, mas não de que linha ele veio. O `SourceScanner` guarda, por
  arquivo, onde cada literal é atribuído (a que nome e em que linha, pelo `sha1` do valor, nunca o valor), e o
  `LiteralLocator` liga o valor à linha do literal. Por isso o achado da categoria 7 vai para a linha do literal.
- Sem `level`: nenhuma regra embutida do PHPStan roda (`customRulesetUsed: true`). A inferência de tipos não depende do
  level.

### Formato dos erros (regra → mapeador)

O JSON de erros do PHPStan só devolve mensagem, linha e identificador (descarta os metadados), então cada evidência viaja
assim (classe `Tcc\PhpStan\Evidence`):

| Campo do erro | Conteúdo |
|---|---|
| identificador | `tcc.` + tipo: `tcc.credential.namedLiteral`, `.knownFormat`, `.connectionPassword`, `.cipherKey`, `tcc.crypto.weakPasswordHash`, `.weakCipher`, `.fixedIv` (o PHPStan só aceita letras, dígitos e pontos) |
| mensagem | JSON em ASCII numa linha: `{"v":1,"kind":...,"category":...,"cwe":...,"severity":...,"confidence":...,"subgroup":...,"details":{...}}` |
| linha | a do sink: a do literal (categoria 7) ou a da chamada insegura (categoria 8) |

- O mapeador descarta tudo que não tem o prefixo `tcc.` (conta no log de depuração) e toda mensagem que não for uma
  evidência válida desta versão (JSON inválido, identificador que não bate com o tipo, enum ou CWE fora da categoria).
- A mensagem não leva o valor do segredo, só nomes (variável, função, cifra). A saída bruta que a web guarda em
  `analises.saida_phpstan` não duplica credenciais. Os erros são `nonIgnorable`: um `// @phpstan-ignore-line` no código
  analisado não esconde achados (há caso de teste).
- **Combinação por sink** (um achado por categoria + arquivo + linha): na categoria 7 vale a evidência mais específica
  (senha de conexão > chave de cifra > formato conhecido > nome) com a **maior** confiança; na 8, a de maior severidade
  e, em empate, a de CWE-327 (cifra fraca e IV fixo na mesma chamada são um achado só). Código de trait é analisado uma
  vez por classe que o usa, e as repetições viram um achado.

### Execução segura (o código analisado nunca roda nem configura a ferramenta)

O `bin/phpstan` do phar faz `require_once` de `<diretório de trabalho>/vendor/autoload.php` (ou do `vendor-dir` do
`composer.json` de lá) **em qualquer comando, até em `--version`**, e procura `phpstan.neon`, `phpstan.neon.dist` etc. no
diretório de trabalho (medido na tarefa 02; `TrapTest::testTrapsAreArmedAgainstANaivePhpStanRun`). O `PhpStanRunner`:

- roda o `analyse` com o diretório de trabalho numa pasta temporária **vazia**, fora do projeto, e a configuração gerada
  a partir de `config/phpstan.neon` em outra pasta temporária, passada por `-c`. Sem `bootstrapFiles`, `--autoload-file`,
  `scanFiles` nem `level`. As regras são classes deste repositório, carregadas pelo autoload do Composer daqui (o phar
  carrega o `vendor/autoload.php` de onde está instalado);
- roda o `--version` a partir da raiz **deste repositório**, nunca do diretório de quem chamou;
- passa o projeto só em `parameters.paths`, arquivo por arquivo (a lista do `ProjectFiles`, o mesmo filtro do upload, sem
  `vendor/`, `node_modules/`, `.git/` e links simbólicos), com strings NEON entre aspas e `%` duplicado (o Nette DI trata
  `%nome%` como parâmetro);
- usa `tmpDir` novo a cada execução (nada de cache entre análises), `phpVersion` fixo em 8.3 e um processo só
  (`maximumNumberOfProcesses: 1`): a saída é determinística.

`tests/Integration/TrapTest.php` prova isso com quatro armadilhas (`tests/Fixtures/trap`: as três do Psalm mais
`phpstan-config`, com `phpstan.neon` e `phpstan.neon.dist` que têm `bootstrapFiles`), pela CLI, pelo caminho da web e pelo
`toolVersions()` chamado de dentro do projeto. Os testes de controle mostram que, do jeito ingênuo, as armadilhas disparam (inclusive no
`--version`); trocando à mão o diretório de trabalho do `PhpStanRunner` pelo do projeto, os testes de CLI falham.

### Robustez: arquivos que o PHPStan não consegue ler

O PHPStan descarta **o resultado de todo o projeto** ("Result is incomplete because of severe errors") quando um arquivo
tem erro de sintaxe ou provoca um erro interno. O runner evita que um arquivo ruim apague os achados dos outros:

1. arquivos com erro de sintaxe (`SyntaxCheck`) e com nome que não é UTF-8 válido nem entram na lista;
2. se ainda sobrar um erro grave (identificador que não é `tcc.` e não ignorável), o arquivo sai da lista e o PHPStan roda
   de novo (no máximo 3 execuções por análise); se continuar, a análise falha com a mensagem do PHPStan;
3. cada exclusão vira um aviso `tcc.runner.*` na saída bruta, que o mapeador registra no log de depuração (o erro de
   sintaxe, no log; as demais, como aviso na CLI).

### Medidas

| Item | Valor |
|---|---|
| Tempo do PHPStan num projeto pequeno (smoke) | cerca de 3 s, a maior parte é a inicialização do contêiner |
| Tempo num projeto sintético de 1.500 arquivos (cerca de 130 mil linhas) | 37 s, um processo só |
| Testes que rodam o PHPStan de verdade (`--group phpstan`: `StructuralCasesTest`, `TrapTest`, `SmokeTest`, `FixtureCasesTest`) | 40 testes em cerca de 2 min 30 s (os três últimos também rodam o Psalm). O resto da suíte (`--exclude-group psalm --exclude-group phpstan`) tem 590 testes e leva cerca de 4 s |

## Pendências

- [x] Escolher o CSS framework (Bootstrap 5.3)
- [x] Verificar como o Psalm trata as proteções parciais e criar stubs → "Cobertura medida do Psalm", acima
- [x] Fixar as versões de Psalm/PHPStan no `composer.lock` (reprodutibilidade): Psalm 6.20.1, PHPStan 2.3.2
