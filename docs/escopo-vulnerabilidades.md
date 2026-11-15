# Escopo de vulnerabilidades — definição detalhada

> Decidido em 23/09/2026. Referência: OWASP Top 10:2025 (https://top10.owasp.org/2025) e o mapeamento oficial de CWEs.
> Este documento é a base das **regras de detecção**, do **ground truth** dos experimentos e das **categorias
> usadas na comparação com a IA**. A IA deve ser avaliada exatamente nestas 8 categorias.

## Decisões gerais

| Tema | Decisão |
|---|---|
| Mapeamento OWASP | Cada achado recebe **um CWE**, e a categoria OWASP 2025 vem do **mapeamento oficial** desse CWE |
| Sources (entrada não confiável) | **Superglobais HTTP:** `$_GET`, `$_POST`, `$_REQUEST`, `$_COOKIE`, `$_FILES` (campos do cliente: `name`, `type`, `full_path`), `$_SERVER` (chaves controláveis: `HTTP_*`, `REQUEST_URI`, `QUERY_STRING`, `PHP_SELF`, `PATH_INFO`), `php://input` / `getallheaders()` (e o apelido `apache_request_headers()`), `filter_input()` como a superglobal que lê (`INPUT_GET`, `INPUT_POST`, `INPUT_COOKIE`; `INPUT_SERVER` só nas chaves controláveis; `INPUT_ENV` não), com a regra do filtro (decisão 3 de 27/10/2026) |
| Fora das sources | Second-order (dados vindos de banco/arquivo), `$argv`, `getenv()`. Ficam como **limitação declarada** no artigo |
| Tipo de projeto | **PHP puro**, procedural e/ou OO (include/require, funções, classes). **Sem** suporte específico a frameworks |
| Versão de PHP | **7.4+ e 8.x** |
| Severidade | **Base por categoria + ajuste por contexto** (regras de ajuste ainda a definir) |
| Fora do escopo | A03, A06, A08, A09, A10 inteiras; nas categorias parciais, tudo o que não está listado abaixo (autorização, CSRF, sessão, SSRF, open redirect, XXE, desserialização, aleatoriedade insegura) |

## Cobertura por categoria do OWASP Top 10:2025

Nenhuma categoria é coberta **por completo**. Cada categoria agrupa de 14 a 40 CWEs, e boa parte deles só pode ser
detectada com a aplicação em execução (autorização, sessão, configuração de servidor), é específica de outras
linguagens (Struts, Hibernate, ASP.NET, Android) ou não depende do código-fonte (supply chain, logging).
Por isso a cobertura é medida em **CWEs cobertos / CWEs mapeados pela OWASP**.

| Categoria OWASP 2025 | Cobertura | CWEs cobertos | CWEs cobertos / total | Vulnerabilidades do escopo |
|---|---|---|---|---|
| **A01** Broken Access Control | 🟡 Parcial | 22, 23, 36 | 3 / 40 | 6 Path Traversal |
| **A02** Security Misconfiguration | 🟡 Parcial (pontual) | 260 | 1 / 16 | 7 Credenciais (só em arquivos de config) |
| A03 Software Supply Chain Failures | ⚪ Não coberta | — | 0 | — |
| **A04** Cryptographic Failures | 🟡 Parcial | 321, 326, 327, 329, 759, 916 | 6 / 32 | 7 (chave cripto) e 8 Criptografia |
| **A05** Injection | 🟢 Parcial (principal foco) | 77, 78, 79, 80, 89, 94, 95, 98 | 8 / 37 | 1, 2, 3, 4, 5 |
| A06 Insecure Design | ⚪ Não coberta | — | 0 | — |
| **A07** Authentication Failures | 🟡 Parcial (pontual) | 259, 798 | 2 / 36 | 7 Credenciais |
| A08 Software or Data Integrity Failures | ⚪ Não coberta | — | 0 | — |
| A09 Security Logging and Alerting Failures | ⚪ Não coberta | — | 0 | — |
| A10 Mishandling of Exceptional Conditions | ⚪ Não coberta | — | 0 | — |

**Resumo:** 5 de 10 categorias têm cobertura parcial (A01, A02, A04, A05, A07) e 5 não são cobertas.
**A05 é o foco principal**: cobre os dois CWEs com mais CVEs da categoria (XSS com mais de 30 mil e SQLi com mais de 14 mil)
e as injeções típicas de PHP (comando, código, inclusão de arquivo).

**Por que as outras 5 ficam fora:**
- **A03:** depende de dependências e pipeline (composer.lock, CVEs de pacotes), não do código analisado.
- **A06:** falha de *design* e de regra de negócio, que não se reduz a um padrão de código.
- **A08:** desserialização (CWE-502) seria detectável, mas **foi excluída por decisão de escopo**. O resto é pipeline e integridade.
- **A09:** ausência de log e alerta é uma propriedade da operação, e é difícil provar estaticamente.
- **A10:** tratamento de exceções exige semântica de execução e tem alto risco de falsos positivos.

**CWEs de A05 não cobertos:** LDAP (90), XPath (643), CRLF/Header (93, 113), SSI (97), EL (917), unsafe reflection
(470), validação genérica (20), além de CWEs específicos de Java/Struts/Hibernate (103, 104, 564) e outros.

## Cobertura dentro de cada vulnerabilidade

Mesmo nas 8 vulnerabilidades do escopo, a detecção tem limites. "Completa" quer dizer: todos os sinks nativos do PHP
para aquele CWE são verificados, **a partir das sources definidas** (superglobais HTTP).

| # | Vulnerabilidade | Cobertura | O que fica **dentro** | O que fica **fora** |
|---|---|---|---|---|
| 1 | SQL Injection | 🟡 Parcial | First-order: superglobal → query (mysqli, PDO, pg, SQLite), inclusive entre arquivos | Second-order (dado salvo no banco e reutilizado), ORMs e query builders de frameworks |
| 2 | XSS | 🟡 Parcial | **Refletido**: superglobal → saída HTML | XSS **armazenado** (stored), **DOM XSS** (JavaScript), validação fina de contexto (atributo, JS, URL) |
| 3 | Command Injection | 🟢 Completa | Todos os sinks de execução de comando; `escapeshellcmd` marcado como proteção parcial (CWE-88) | — |
| 4 | Code Injection | 🟢 Completa | `eval`, `assert`, `create_function`, callbacks e funções dinâmicas controladas pelo usuário | `preg_replace` com `/e` (removido no PHP 7, fora da versão-alvo) |
| 5 | File Inclusion | 🟢 Completa | `include` / `require` (e `_once`) com dado do usuário (LFI e RFI) | — |
| 6 | Path Traversal | 🟡 Parcial | Funções nativas de arquivo, caminhos relativos (CWE-23) e absolutos (CWE-36) | Links simbólicos (CWE-59/61), Zip Slip (`ZipArchive::extractTo`), streams wrappers exóticos |
| 7 | Credenciais hardcoded | 🟡 Parcial | Literais com nome de segredo, formatos conhecidos de chave, senha literal em conexão de banco, `.env` / config versionados | Segredo com nome genérico (`$x = 'abc'`), segredos ofuscados ou em base64, histórico do git |
| 8 | Criptografia insegura | 🟡 Parcial | Hash fraco para senha, algoritmo/modo fraco, IV fixo (a chave literal é achado da categoria 7, CWE-321) | Aleatoriedade insegura (CWE-338), validação de certificado TLS (`CURLOPT_SSL_VERIFYPEER => false`, CWE-295), gestão e rotação de chaves |

**Resumo:** 3 vulnerabilidades com cobertura completa (3, 4, 5) e 5 com cobertura parcial (1, 2, 6, 7, 8).
Os itens "fora" entram no artigo como **limitações declaradas**. Nos experimentos, o ground truth deve conter **só**
o que está "dentro", para não penalizar nem o algoritmo nem a IA por algo que está fora do escopo.

## Resumo das 8 vulnerabilidades

| # | Vulnerabilidade | CWE principal | OWASP 2025 | Tipo de análise | Apoio | Severidade base |
|---|---|---|---|---|---|---|
| 1 | SQL Injection | CWE-89 | A05 Injection | Fluxo (taint) | Psalm `sql` | Crítica |
| 2 | Cross-Site Scripting (XSS refletido) | CWE-79 | A05 Injection | Fluxo (taint) | Psalm `html` | Alta |
| 3 | Command Injection | CWE-78 | A05 Injection | Fluxo (taint) | Psalm `shell` | Crítica |
| 4 | Code Injection | CWE-94 / CWE-95 | A05 Injection | Fluxo (taint) | Psalm `eval`, `callable` | Crítica |
| 5 | File Inclusion (LFI/RFI) | CWE-98 | A05 Injection | Fluxo (taint) | Psalm `include` | Crítica |
| 6 | Path Traversal | CWE-22 | **A01** Broken Access Control | Fluxo (taint) | Psalm `file` | Alta |
| 7 | Credenciais hardcoded | CWE-798 / CWE-259 (config: CWE-260; chave cripto: CWE-321) | **A07** Authentication Failures (CWE-260 → A02; CWE-321 → A04) | Padrão estrutural | PHPStan + regra própria | Alta |
| 8 | Criptografia insegura | CWE-327 / 326 / 916 / 759 / 329 / 321 | A04 Cryptographic Failures | Padrão estrutural | PHPStan + regra própria | Média a Alta |

**Mudanças em relação à Tabela 1 da proposta:**
- Path Traversal foi de A05 para **A01**.
- Credenciais hardcoded foram de A04 para **A07**.
- Entraram **Code Injection** e **File Inclusion**.

---

## Detalhamento

Legenda: **Sinks** são os pontos perigosos onde o dado não confiável chega. **Sanitizers** são as funções que
neutralizam o dado (o achado é descartado ou tem a severidade reduzida). "Parcial" significa que a função
protege só em alguns contextos.

### 1. SQL Injection — CWE-89 · A05
- **Sinks:** `mysqli_query`, `mysqli_multi_query`, `mysqli_real_query`, `mysqli::query`, `mysqli::multi_query`,
  `mysqli::real_query`, `PDO::query`, `PDO::exec`, `PDO::prepare` / `mysqli::prepare` **quando a string SQL é
  concatenada com dado não confiável**, `pg_query`, `pg_send_query`, `sqlite_query` / `SQLite3::query` / `SQLite3::exec`.
  Incorporados pela decisão 2 de 27/10/2026 (sinks nativos do Psalm, sempre no argumento da consulta): `mysqli_prepare`,
  `mysqli_stmt::prepare` / `mysqli_stmt_prepare` / `new mysqli_stmt($conexao, $consulta)`, `mysqli::execute_query` /
  `mysqli_execute_query`, `pg_exec`, `pg_prepare`, `pg_query_params`, `pg_send_prepare`, `pg_send_query_params`,
  `pg_put_line`.
- **Sanitizers:** prepared statement com bind (`bind_param`, `bindValue`, `execute([...])`); cast `(int)`,
  `intval`, `(float)`; **whitelist** (ver "Whitelist"). **Parcial:** `mysqli_real_escape_string`, `PDO::quote`,
  `addslashes` (só protegem dentro de aspas; em contexto numérico continua vulnerável).
- **Exemplo:** `$id = $_GET['id']; mysqli_query($c, "SELECT * FROM u WHERE id = $id");`

### 2. XSS refletido — CWE-79 · A05
- **Sinks:** `echo`, `print`, `<?= ?>`, `printf`, `vprintf`, `print_r` / `var_dump` / `var_export` com saída direta
  (`var_export` incorporado pela decisão 2 de 27/10/2026), `exit` / `die` com string.
- **Sanitizers:** `htmlspecialchars` e `htmlentities` (conferir `ENT_QUOTES` em contexto de atributo), cast
  numérico, `filter_var` / `filter_input` com `FILTER_VALIDATE_INT`, `FILTER_VALIDATE_FLOAT`, `FILTER_VALIDATE_BOOLEAN`,
  `FILTER_SANITIZE_NUMBER_INT` ou `FILTER_SANITIZE_NUMBER_FLOAT` (decisão 1); **whitelist** (ver "Whitelist"). **Parcial:** `strip_tags` (não protege
  dentro de atributos), `filter_var` / `filter_input` com os demais `FILTER_SANITIZE_*`.
- **Fora do escopo:** XSS armazenado (second-order) e DOM XSS (JavaScript).
- **Exemplo:** `echo "Olá " . $_GET['nome'];`

### 3. Command Injection — CWE-78 · A05
- **Sinks:** `exec`, `system`, `shell_exec`, `passthru`, `popen`, `proc_open`, operador crase `` `...` ``, `pcntl_exec`.
- **Sanitizers:** `escapeshellarg`; **whitelist** (ver "Whitelist"). **Parcial:** `escapeshellcmd` (permite injeção de
  argumentos, CWE-88).
- **Exemplo:** `system("ping -c 1 " . $_POST['ip']);`

### 4. Code Injection — CWE-94 / CWE-95 · A05
- **Sinks:** `eval`, `assert` com string (PHP < 8), `create_function` (PHP 7.x), chamada dinâmica controlada pelo
  usuário: `call_user_func`, `call_user_func_array`, `$func()`, `array_map` / `usort` com callback vindo da source,
  e as funções similares com callback `uasort`, `uksort`, `array_walk`, `array_walk_recursive`, `array_reduce`.
  Incorporados pela decisão 2 de 27/10/2026 (sinks nativos do Psalm): `forward_static_call`,
  `forward_static_call_array`, `register_shutdown_function`, `register_tick_function`. O callback de `array_filter`
  fica como limitação (o Psalm não aplica sink a ele; ver `docs/arquitetura.md`).
- **Sanitizers:** não existem sanitizers genéricos. Só a **whitelist** (`in_array` com strict / `match` / `switch`
  sobre valores fixos) neutraliza, e o algoritmo precisa reconhecer esse padrão.
- **Exemplo:** `eval('$x = ' . $_GET['expr'] . ';');`

### 5. File Inclusion (LFI/RFI) — CWE-98 · A05
- **Sinks:** `include`, `include_once`, `require`, `require_once`.
- **Sanitizers:** whitelist de arquivos. **Parcial:** `basename` (bloqueia a travessia de diretório, mas ainda
  permite incluir qualquer arquivo do diretório atual).
- **Severidade:** Crítica (pode levar a execução remota de código com RFI ou com log poisoning).
- **Exemplo:** `include $_GET['page'] . '.php';`

### 6. Path Traversal — CWE-22 · A01
- **Sinks:** `fopen`, `file_get_contents`, `file_put_contents`, `readfile`, `file`, `unlink`, `copy`, `rename`,
  `mkdir`, `rmdir`, `opendir`, `scandir`, `is_file` / `file_exists` (baixo risco), `move_uploaded_file` (destino),
  `highlight_file` / `show_source`. Incorporados pela decisão 2 de 27/10/2026 (sinks nativos do Psalm):
  `parse_ini_file`, `chown`, `lchown`, `tempnam`, `php_strip_whitespace`.
- **Sanitizers:** `basename`; `realpath` **seguido de** verificação de prefixo (`str_starts_with` / `strpos === 0`)
  do diretório permitido; whitelist.
- **Exemplo:** `readfile('uploads/' . $_GET['file']);`
- **Observação:** `include` com dado não confiável é classificado como **File Inclusion (5)**, e não aqui, para
  evitar contar o mesmo achado duas vezes.

### Decisões de 27/10/2026 (categorias 1 a 6)

> Decididas com o usuário depois da tarefa 01. Valem igualmente para o algoritmo, o gabarito e o prompt da IA.

| # | Tema | Decisão |
|---|---|---|
| 1 | `FILTER_SANITIZE_NUMBER_INT` e `FILTER_SANITIZE_NUMBER_FLOAT` | **Sanitizer completo**, como o cast numérico (só sobram dígitos, sinais e separadores). Os demais `FILTER_SANITIZE_*` continuam como proteção parcial de XSS |
| 2 | Sinks nativos do Psalm fora das listas acima | **Mantidos** e incorporados às listas das seções 1 a 6: `mysqli_prepare`, `mysqli_stmt::prepare` / `mysqli_stmt_prepare`, `pg_exec`, `pg_prepare`, `pg_query_params`, `pg_send_prepare`, `pg_send_query_params`, `pg_put_line` (SQL, no argumento da consulta); `parse_ini_file`, `chown`, `lchown`, `tempnam`, `php_strip_whitespace` (arquivo); `var_export` sem retorno (saída); `forward_static_call`, `forward_static_call_array`, `register_shutdown_function`, `register_tick_function` (chamada dinâmica) |
| 3 | `filter_input` | **Source**, como as superglobais. Com `FILTER_DEFAULT` / `FILTER_UNSAFE_RAW` (ou sem filtro) devolve o dado bruto; com filtro de validação ou de sanitização, vale a regra desse filtro (ex.: `FILTER_VALIDATE_INT` e `FILTER_SANITIZE_NUMBER_INT` neutralizam) |

### 7. Credenciais hardcoded — CWE-798 / CWE-259 · A07 (chave cripto: CWE-321 · A04)
- **Onde procurar:** arquivos `.php` (regras próprias executadas pelo motor do PHPStan) e **arquivos de configuração
  versionados** (`.env` e `.env.*`, `*.ini`, `*.yml` / `*.yaml`, `*.json` e `config.php` que retorna array; scanner
  próprio, sem PHPStan, ver "Arquivos de configuração").
- **Padrões em `.php`.** O achado fica sempre na **linha do literal** (`docs/metodologia-avaliacao.md`, seção 1): um
  segredo é um achado só, mesmo que seja usado em outra linha.
  - **Literal com nome de segredo:** string literal não vazia, que não é marcador nem frase (ver "Descartar"),
    atribuída a variável (`$dbPassword = '...'`), constante (`const` / `define`), propriedade (`$this->token = '...'` ou
    valor padrão da declaração), chave de array (`$cfg['pass'] = '...'`, `['password' => '...']`), valor padrão de
    parâmetro (`function f($senha = '...')`) ou variável estática, cujo **nome** indique segredo. Literal quer dizer `'...'`,
    `"..."` sem variáveis, heredoc/nowdoc sem variáveis e concatenação só de literais. Nomes (decisão 4, por palavra do
    nome): `password`, `passwd`, `pwd`, `pass`, `secret`, `api_key`, `apikey`, `token`, `auth`, `private_key`,
    `client_secret` e, em português, `senha`, `segredo`, `chave_api`, `chave_secreta`, `chave_privada`.
  - **Senha de conexão com o banco:** literal passado como senha em `new PDO(...)`, `new mysqli(...)`,
    `mysqli_connect(...)`, `mysqli_real_connect(...)` (e `$mysqli->real_connect(...)`, a mesma API; o objeto precisa ser
    um `mysqli` ou subclasse), `pg_connect("... password=...")` e `pg_pconnect("... password=...")`. `mysql_connect`
    fica fora: não existe no PHP 7.4+. O PHPStan resolve o valor mesmo quando ele chega por variável, constante,
    constante de classe ou concatenação, e o achado vai para a linha do literal, não para a da conexão. Ex.:
    `$dbPassword = '...'` na L9 e `mysqli_connect(..., $dbPassword, ...)` na L10 geram um achado só, na L9, com
    **confiança alta** (a conexão confirma o uso); o nome genérico (`$x = 'abc'` usado numa conexão) também é
    reportado, na linha do `$x`. Argumentos nomeados (`password: '...'`) valem. A senha literal de uma conexão é
    reportada **mesmo com espaço em branco** (`'senha com espaços'`).
  - **Chave de cifra:** literal usado como chave (`passphrase`) de `openssl_encrypt`, direto ou por variável ou
    constante, na linha do literal → CWE-321 · A04. Só `openssl_encrypt`, como na categoria 8. Também vale com espaço.
  - **Formatos conhecidos**, em **qualquer** literal e com qualquer nome de variável (confiança alta):

    | Formato | Expressão |
    |---|---|
    | Chave de acesso da AWS | `(AKIA\|ASIA)[0-9A-Z]{16}` |
    | Chave privada PEM | `-----BEGIN (RSA \|EC \|DSA \|OPENSSH \|ENCRYPTED \|PGP )?PRIVATE KEY( BLOCK)?-----` |
    | Token do GitHub | `gh[pousr]_[A-Za-z0-9]{30,}` e `github_pat_[A-Za-z0-9_]{22,}` |
    | Chave secreta do Stripe | `[sr]k_live_[0-9A-Za-z]{16,}` |
    | Token do Slack | `xox[abprs]-[0-9A-Za-z-]{10,}` |
    | Chave de API do Google | `AIza[0-9A-Za-z_-]{35}` |

    Um miolo que é só máscara (um caractere repetido, ex.: `ghp_` seguido de 36 `x`) não conta. A lista fica num só
    lugar do código (`src/Rule/Secret/SecretFormat.php`).
- **Descartar:**
  - **frase** (decidido em 27/10/2026): na **heurística por nome**, o literal com espaço em branco no meio (depois de
    tirar os espaços das pontas) é mensagem ou rótulo, não segredo (`$erros['senha'] = 'Informe a senha'`,
    `['password' => 'Senha do usuário']`). Não vale para formato conhecido, senha literal passada a uma conexão de banco
    nem chave literal de `openssl_encrypt`, que continuam reportados com espaço. Vale também nos arquivos de
    configuração (`MAIL_PASSWORD=Informe a senha`);
  - **marcadores** (a lista fica em `src/Rule/Secret/Placeholder.php`): valor vazio ou só de espaços; `changeme`,
    `change_me`, `change-it`, `replace_me`, `todo`, `tbd`, `fixme`, `none`, `null`, `n/a`, `[redacted]`, `yourpassword`;
    só caracteres de máscara (`xxx`, `***`, `...`, `----`); `<password>`, `{{ secret }}`; referências a variável
    (`${DB_PASSWORD}`, `$DB_PASSWORD`, `%env(DB_PASSWORD)%`); e o que começa com `your`/`sua`/`insert`/`put`/`enter`
    seguido de separador (`your_password_here`, `sua-senha`) ou termina em `_here`/`_aqui`. `secret`, `password` e
    `admin` **não** são marcadores: são credenciais fracas de verdade;
  - leitura via `getenv()` / `$_ENV` (não é literal);
  - comparação ou qualquer uso que não seja atribuição de valor (`if ($x === 'password')`, `case 'senha':`, argumento
    de chamada que não seja a senha de conexão ou a chave de `openssl_encrypt`).
- **Classificação:**
  - **CWE:** 259 quando o nome indica senha ou o literal é a senha de uma conexão de banco; 798 nos demais segredos e
    nos formatos conhecidos; 321 na chave de cifra; 260 em arquivo de configuração. Quando várias regras acertam o
    mesmo literal, vale a mais específica: senha de conexão > chave de cifra > formato conhecido > nome de segredo, e
    a confiança é a maior entre elas.
  - **Severidade:** Alta. **Confiança:** Alta em formato conhecido, senha de conexão e chave de cifra; Média quando
    só o nome indica o segredo (heurística).
- **Arquivos de configuração** (scanner próprio `ConfigFileSecretsRule`, detector `REGRA_PROPRIA`, **CWE-260 · A02**,
  linha do valor): chave cujo nome indica segredo (mesma regra de nomes) com valor preenchido que não é marcador →
  confiança média; valor em formato conhecido, em qualquer chave, ou chave PEM em qualquer linha → confiança alta.
  Cada formato tem um leitor simples e tolerante: `.env` (`CHAVE=valor`, `export`, aspas, `#`), `.ini` (`;` e `#`),
  YAML (mapas aninhados, listas de ambiente do docker-compose `- CHAVE=valor`, blocos `|` e `>` ignorados) e JSON (a
  linha onde o valor começa). `config.php` é o `.php` cujo nome começa com `config` ou que está numa pasta `config`,
  `configs` ou `conf` **e** devolve um array literal no nível de cima (`return [...]`); só o array devolvido é do
  scanner, e as regras do PHPStan o ignoram, para o mesmo literal nunca virar dois achados. O resto desses arquivos é
  código `.php` comum. `package.json`, `package-lock.json`, `composer.json` e `tsconfig.json` ficam de fora.
  `.xml`, `.neon` e `.conf` **não** fazem parte do conjunto de arquivos do projeto (decidido em 27/10/2026, filtro
  comum `src/ProjectFiles.php`): o algoritmo não os lê, e por isso o upload da web e a entrada da IA também não os
  incluem (o `psalm.xml` e o `phpstan.neon` de um upload nem chegam ao disco).
- **Limites** (entram no artigo; os exemplos estão em `tests/Fixtures/structural/edge/limitations.php`):
  - o nome decide, com um único filtro de valor (a frase com espaço, ver "Descartar"): `$tokenName = 'csrf_token'`,
    `$passwordLabel = 'Senha'`, `$erros['senha'] = 'senha_obrigatoria'`, `['password' => 'required|min:8']` e
    `define('AUTH_COOKIE', 'sessao_usuario')` ainda saem como achado (falsos positivos de confiança média), e
    `$x = 'abc123'` sem uso em conexão ou em `openssl_encrypt` não sai (falso negativo);
  - só literais de string: `$pin = 123456`, `base64_decode('...')` e segredos ofuscados ficam de fora, assim como o
    literal que é só o valor padrão de `getenv('X') ?: 'segredo'`;
  - o literal de uma senha de conexão ou de uma chave precisa estar no **mesmo arquivo** do uso para o achado ir para a
    linha dele. Um `define('DB_PASS', '...')` em `config.php` usado em `db.php` tem o valor resolvido, mas a linha não é
    ligada: o literal sai só se o nome da constante indicar segredo (confiança média);
  - código em arquivo com erro de sintaxe não é analisado (o aviso aparece no log); `// @phpstan-ignore` no código
    analisado **não** esconde achados.

### 8. Criptografia insegura — A04
Três subgrupos. O achado fica na linha da **chamada insegura**, mesmo quando a cifra ou o IV vêm de uma variável ou
constante definida em outra linha; o PHPStan resolve esses valores (`$m = 'des-ecb'; openssl_encrypt($d, $m, ...)`,
`const CIPHER = 'RC4'`, `str_repeat("\0", 16)`):

| Subgrupo | CWE | Padrões | Severidade base | Confiança |
|---|---|---|---|---|
| **Hash fraco para senha** | CWE-916 (CWE-759 em `crypt` sem salt) | `md5`, `sha1`, `hash(<qualquer algoritmo>)` e `crypt` sem salt adequado aplicados a um valor **de senha** (ver abaixo), em vez de `password_hash` / `password_verify` | Alta | Média (o contexto de senha é heurístico) |
| **Algoritmo/modo fraco** | CWE-327 | `openssl_encrypt` / `openssl_decrypt` com `des-*`, `des-ede3*`, `rc2-*`, `rc4*`, `bf-*` ou `*-ecb` (sem diferenciar maiúsculas); qualquer `mcrypt_*`; RSA sem OAEP: `openssl_public_encrypt` sem o 4º argumento (o padrão é `OPENSSL_PKCS1_PADDING`) ou com `OPENSSL_PKCS1_PADDING` | Média | Alta |
| **IV/chave fixos** | CWE-329 (IV); chave literal → categoria 7, CWE-321 | `openssl_encrypt` com **IV literal**, constante ou vazio (5º argumento); IV não informado conta como vazio. Em modo ECB (que não usa IV) o IV não é verificado | Média | Alta |

- **Contexto de senha** (hash fraco). Só nome de **senha** vale (`password`, `passwd`, `pwd`, `pass`, `senha`, comparados
  por palavra); `token`, `secret` e `api_key` não. O hash é de senha quando:
  - o dado hasheado tem um nome de senha em alguma parte: `md5($senha)`, `md5($_POST['password'])`,
    `sha1($user->getPassword())`, `hash('sha256', $salt . $senha)`, `md5($req->get('senha'))`; ou
  - o resultado é gravado ou comparado como senha: `$password = md5($x)`, `['senha' => sha1($x)]`,
    `if (md5($x) === $row['password'])`, `$user->setPassword(md5($x))`.

  `md5`/`sha1`/`hash` de checksum, ETag ou chave de cache **não** é reportado, nem `hash_hmac`, `hash_pbkdf2`,
  `sha1_file`, `password_hash` e `password_verify`. O nome da função (`hashPassword($raw)`) não conta. Em `crypt()`, o
  salt de bcrypt (`$2y$`, `$2a$`, `$2b$`) e de SHA-crypt (`$5$`, `$6$`) é adequado; sem salt (CWE-759) ou com salt
  constante de outro tipo (ex.: `'ab'`, do DES) é reportado (CWE-916); salt que não é constante não é reportado.
- **Cifra fraca e IV fixo na mesma chamada** são um achado só (CWE-327, o de maior severidade; em empate, a cifra).
  `openssl_decrypt` só tem a verificação da cifra; IV e chave fixos valem só em `openssl_encrypt`, como o escopo descreve.
- **Não reporta:** `aes-*-cbc/ctr/gcm`, IV de `random_bytes` / `openssl_random_pseudo_bytes`, chave de `getenv`, OAEP,
  cifra que não é constante (vinda de configuração) e chamadas com `...$args`.
- **Fora do escopo:** aleatoriedade insegura (`rand` / `mt_rand` / `uniqid` para tokens, CWE-338) e TLS
  (`CURLOPT_SSL_VERIFYPEER`, CWE-295).
- **Limites** (entram no artigo): IV derivado de uma constante (`substr(md5('fixo'), 0, 16)`) não é constante para o
  tipo e não é reportado; `call_user_func('md5', $senha)` e `$f($senha)` não são vistos; `use function md5 as resumo`
  não é reconhecido; o contexto de senha vem do nome, então `md5($token)` não sai e um campo de senha com nome genérico
  também não; código **inalcançável** (depois de `return`, `throw` ou `exit`) não é percorrido pelo PHPStan, então as
  chamadas dele (esta categoria e as senhas de conexão e chaves de cifra da 7) não saem, embora os literais com nome ou
  formato de segredo, que são lidos sem tipos, continuem saindo.

### Decisões de detecção das categorias 7 e 8

> Decidido em 26/10/2026 com o usuário, antes da tarefa 02. Vale igualmente para o algoritmo, o gabarito e o prompt da IA.

| # | Tema | Decisão |
|---|---|---|
| 1 | Papel do PHPStan | As regras das categorias 7 e 8 em arquivos `.php` são **regras próprias escritas como regras customizadas do PHPStan** (`PHPStan\Rules\Rule`), registradas na config gerada pelo `PhpStanRunner`. O motor do PHPStan resolve literais através de variáveis e constantes (`$m = 'des-ecb'; openssl_encrypt($d, $m, ...)`, `const KEY = '...'`, constantes de classe), e é isso que justifica a ferramenta como apoio. Os arquivos de configuração (`.env`, `*.ini`, `*.yml` / `*.yaml`, `*.json`, `config.php` que retorna array) são lidos por uma `RuleInterface` própria, sem PHPStan |
| 2 | Detector exibido | Regras customizadas no PHPStan → `PHPSTAN` (a documentação explica que são regras próprias executadas no motor do PHPStan). Scanner de arquivos de configuração → `REGRA_PROPRIA` |
| 3 | `openssl_encrypt` | Chave literal → `CREDENCIAL_HARDCODED` / CWE-321. IV literal, constante ou vazio → `CRIPTO_INSEGURA` / CWE-329. Cifra ou modo fraco → `CRIPTO_INSEGURA` / CWE-327. Cifra fraca e IV fixo na mesma chamada → **um** achado `CRIPTO_INSEGURA` (o de maior severidade; em empate, CWE-327). A chave literal continua sendo um achado à parte, de outra categoria |
| 4 | Nomes de segredo em português | Além da lista em inglês: `senha`, `segredo`, `chave_api`, `chave_secreta`, `chave_privada`. A comparação é **por palavra do nome** (partes separadas por `_`, `-` ou camelCase, sem diferenciar maiúsculas), nunca por substring: `$passo` não casa com `pass`. `chave` sozinha **não** entra, pelo mesmo motivo que `key` sozinho não está na lista em inglês (nome genérico, ex.: `$chave = 'id'`) |
| 5 | CWE da credencial | CWE-259 quando o nome indica **senha** (`password`, `passwd`, `pwd`, `pass`, `senha`) ou o literal é a senha de uma conexão de banco; CWE-798 para os demais segredos e formatos conhecidos; CWE-260 em arquivo de configuração; CWE-321 em chave de cifra. O CWE não entra no matching (só categoria, arquivo e linha) |
| 6 | Recomendação da categoria 8 | Um texto pré-definido **por subgrupo** (hash fraco de senha, algoritmo/modo fraco, IV/chave fixos). As demais categorias têm um texto cada |

#### Interpretações da implementação (tarefa 02, 27/10/2026)

> Resolvidas pelo usuário em 27/10/2026, depois do relatório da tarefa 02 ("pergunta N" é a numeração desse relatório).
> As de status **decidido** foram escolhas dele e mudaram o código (frase, conexões de banco e filtro de arquivos); as de
> status **aceita** são interpretações do escopo, na leitura mais literal e conservadora, que ele aprovou como estão.
> Valem igualmente para o algoritmo, o gabarito e o prompt da IA, porque mudam o que o algoritmo reporta e o que o
> gabarito e o prompt precisam considerar. Os detalhes estão nas seções 7 e 8 acima.

| # | Tema | Interpretação ou decisão | Status |
|---|---|---|---|
| 7 | Linha do achado | Categoria 7: a linha do **literal**, mesmo quando ele chega a uma conexão ou a `openssl_encrypt` por variável ou constante, **no mesmo arquivo** (entre arquivos a ligação não é feita: o literal sai pelo nome, com confiança média). Categoria 8: a linha da **chamada insegura**, mesmo quando a cifra ou o IV vêm de variável ou constante. É a leitura de `docs/metodologia-avaliacao.md`, seção 1 | Interpretação aceita (27/10/2026; pergunta 9 para a ligação entre arquivos) |
| 8 | Alvos da atribuição | Contam como "variável, constante, propriedade ou chave de array": `$x = ...`, `const` e `define`, `$this->x = ...` e a propriedade declarada com valor, `$a['k'] = ...` e `['k' => ...]`, a variável estática e o **valor padrão de parâmetro** (`function f($senha = '...')`; o escopo não o cita, mas é um literal atribuído a uma variável com nome de senha). Só literais de string (inteiro, `base64_decode(...)` e `getenv('X') ?: '...'` ficam de fora) | Interpretação aceita (27/10/2026; pergunta 2) |
| 9 | Conexões de banco | As quatro formas do escopo (`new PDO`, `new mysqli`, `mysqli_connect` e `pg_connect`) mais `mysqli_real_connect` (a função e o método `->real_connect`, a mesma API) e `pg_pconnect`. `mysql_connect` fica fora porque não existe no PHP 7.4+; `oci_connect`, `sqlsrv_connect` e a senha dentro do DSN do PDO também não entram. Senha vazia e marcador não são reportados; a senha literal de uma conexão vale com espaço | **Decidido pelo usuário** em 27/10/2026 (pergunta 3) |
| 10 | Formatos conhecidos ("e similares") | Os da tabela da seção 7: AWS (`AKIA`, `ASIA`), PEM (RSA, EC, DSA, OPENSSH, ENCRYPTED, PGP), GitHub (`ghp_`, `gho_`, `ghu_`, `ghs_`, `ghr_`, `github_pat_`), Stripe (`sk_live_`, `rk_live_`), Slack (`xoxa-`, `xoxb-`, `xoxp-`, `xoxr-`, `xoxs-`) e Google (`AIza`). Miolo só de máscara (`ghp_` + `x` repetido) não conta | Interpretação aceita (27/10/2026; pergunta 4) |
| 11 | Marcadores | A lista da seção 7. `secret`, `password` e `admin` **não** são marcadores (credenciais fracas de verdade) | Interpretação aceita (27/10/2026) |
| 12 | Hash fraco de senha | CWE-916 em `md5`, `sha1`, `hash()` (qualquer algoritmo) e `crypt` com salt fraco; CWE-759 só em `crypt` sem salt; CWE-327 não é usado neste subgrupo. O contexto de senha vem só do **nome** (`password`, `passwd`, `pwd`, `pass`, `senha`) no dado hasheado, no alvo da atribuição, na chave do array, no lado da comparação ou no método chamado; o nome da função que contém o hash não conta. Confiança média | Interpretação aceita (27/10/2026; pergunta 5) |
| 13 | Algoritmo/modo fraco | CWE-327 em todo o subgrupo (CWE-326 não é usado). Cada chamada a `mcrypt_*` é um achado (a extensão foi removida do PHP 7.2). `openssl_public_encrypt` só é verificada quanto ao padding PKCS#1 | Interpretação aceita (27/10/2026; pergunta 6) |
| 14 | IV e chave fixos | Só em `openssl_encrypt` (não em `openssl_decrypt`), como o escopo descreve. IV não informado conta como vazio, exceto em modo ECB. Chave literal: confiança alta; vale com espaço | Interpretação aceita (27/10/2026; pergunta 8) |
| 15 | Arquivos de configuração | `config.php` é o `.php` com nome `config*` ou numa pasta `config`/`configs`/`conf` que devolve um array literal; só o array devolvido é do scanner (CWE-260), o resto é código (CWE-259/798). `.env` e `.env.*` (inclusive `.env.example`), `*.ini`, `*.yml`/`*.yaml` e `*.json` (menos `package.json`, `package-lock.json`, `composer.json` e `tsconfig.json`). `.xml`, `.neon` e `.conf` **saíram do filtro comum de arquivos** (`src/ProjectFiles.php`): o algoritmo não os lê, e o upload da web e a entrada da IA também não os incluem | **Decidido pelo usuário** em 27/10/2026 (pergunta 7) para `.xml`, `.neon` e `.conf`; o resto é interpretação aceita |
| 16 | Valor que parece frase | Na heurística por **nome**, o literal com espaço em branco no meio (sem contar os das pontas) é descartado: `$erros['senha'] = 'Informe a senha'` não sai. Formato conhecido, senha literal passada a uma conexão de banco e chave literal de `openssl_encrypt` continuam reportados com espaço. Vale no código `.php` e nos arquivos de configuração | **Decidido pelo usuário** em 27/10/2026 (pergunta 1) |

---

## Severidade

**Escala:** Crítica > Alta > Média > Baixa.

1. Cada achado começa com a **severidade base** da sua categoria (ou subgrupo, no caso da criptografia), conforme a tabela de resumo.
2. **Única regra de ajuste:** se entre a source e o sink existe uma **proteção parcial**, a severidade **desce 1 nível**
   (Crítica → Alta → Média → Baixa).
   - Proteções parciais: `mysqli_real_escape_string`, `PDO::quote`, `addslashes` (SQLi); `strip_tags`,
     `filter_var` / `filter_input` com `FILTER_SANITIZE_*`, exceto `FILTER_SANITIZE_NUMBER_INT` / `NUMBER_FLOAT`, que são
     sanitizers completos (XSS); `escapeshellcmd` (Command Injection); `basename` em `include` (File Inclusion).
3. Se existe uma **proteção correta** (sanitizer completo ou whitelist reconhecida), o achado **não é reportado**.
4. Fluxo indireto (entre funções/arquivos) **não** reduz a severidade.

Não existem regras para *subir* a severidade. O caso do hash fraco em senha já está coberto pela severidade base do subgrupo (Alta).
MD5/SHA1 fora do contexto de senha (ex.: checksum) **não é reportado**.

## Confiança

Cada achado tem um nível de **confiança**, que aparece no relatório e **pesa no score**:

| Confiança | Quando | Exemplos |
|---|---|---|
| **Alta** | Fluxo source→sink confirmado pelo taint do Psalm, ou padrão inequívoco | SQLi/XSS/Cmd/Code/Include/Path com taint confirmado; `openssl_encrypt(..., 'des-ecb', ...)`; chave em formato conhecido (`AKIA...`, PEM) |
| **Média** | Detecção por **heurística** | Credencial identificada só pelo nome da variável; hash fraco identificado como "de senha" pelo contexto (nome da variável ou campo) |

Achados de confiança média pesam metade no score (ver "Score de segurança").

## Score de segurança

> Decidido em 26/10/2026. Implementado em `src/SecurityScore.php`.

Nota de 0 a 100 por projeto (quanto maior, mais seguro), calculada por **decaimento exponencial**:

```
P     = Σ peso da severidade × peso da confiança   (soma sobre todos os achados)
score = round(100 × e^(−P / 25))
```

| Severidade | Peso | | Confiança | Peso |
|---|---|---|---|---|
| Crítica | 10 | | Alta | ×1,0 |
| Alta | 5 | | Média | ×0,5 |
| Média | 2 | | | |
| Baixa | 1 | | | |

| Exemplo | P | Score |
|---|---|---|
| Nenhum achado | 0 | 100 |
| 1 Alta com confiança média | 2,5 | 90 |
| 1 Crítica | 10 | 67 |
| 3 Críticas | 30 | 30 |
| 2 Críticas + 4 Altas (2 de confiança média) + 1 Média | 37 | 23 |

- **Por que exponencial:** cada achado novo pesa um pouco menos que o anterior, então o score ainda diferencia
  projetos muito vulneráveis entre si. Num desconto linear, projetos com várias críticas empatariam em 0.
  Na prática, o score só chega a 0 com P ≥ ~133 (ex.: 14 críticas).
- **Não normaliza pelo tamanho do projeto:** uma SQL Injection é igualmente grave num projeto de 100 ou de 10 mil linhas.
- O score **não** faz parte do JSON de saída (a IA não o produz) e **não** afeta VP/FP/FN. Ele aparece só no relatório
  (e no banco, coluna `analises.score`).
- Faixas usadas na cor do relatório: ≥ 80 verde · 50–79 amarelo · 25–49 laranja · < 25 vermelho.

## Whitelist (proteção válida)

Vale para **todas as categorias de fluxo, de 1 a 6** (SQL Injection, XSS, Command Injection, Code Injection, File
Inclusion e Path Traversal), e não só para 4 a 6: um valor restrito a literais não carrega dado do usuário, em qualquer
sink. Estes padrões **neutralizam** o achado:

| Padrão | Exemplo |
|---|---|
| `in_array` **estrito** com array literal | `if (in_array($p, ['home', 'sobre'], true)) { include "$p.php"; }` |
| `switch` / `match` com literais | `$f = match($p) { 'a' => 'a.php', 'b' => 'b.php', default => 'home.php' };` |
| Mapa array fixo (lookup) | `$pages = ['home' => 'home.php']; include $pages[$_GET['p']] ?? 'home.php';` |

**Não** são reconhecidos como whitelist:
- `in_array` sem `true` (a comparação frouxa permite bypass);
- validação por **regex** (`preg_match`). O achado é reportado normalmente.

**Limitação conhecida do algoritmo:** nesses dois casos o achado é reportado e pode ser um **falso positivo**. O gabarito
marca como seguro o que é seguro de fato (ex.: uma regex `^[a-z]+$` antes do `include`), então o achado do algoritmo
nesse padrão conta como FP, e o da IA também, quando ela o reporta. É uma **fonte conhecida de FPs**, a registrar como
limitação no artigo.

Como é conferido: o Psalm estreita o tipo da variável a literais em `in_array` estrito, `switch` e `match`, e o mapa fixo
só lê valores literais, então o dado deixa de ser dado do usuário antes de chegar ao sink, qualquer que seja a categoria.
`tests/Fixtures/whitelist/todas-categorias.php` tem, para cada categoria de 1 a 6, os quatro padrões protegidos e os dois
reportados, e `tests/Integration/WhitelistCategoriesTest.php` confere que o resultado é o mesmo nas seis.

## Recomendações pré-definidas

> Textos definidos em 27/10/2026 (tarefa 01). Ficam num único lugar do núcleo, `src/Recommendation.php`:
> `Recommendation::forCategory(Category)` e, na criptografia insegura, `Recommendation::forCryptoSubgroup(CryptoSubgroup)`.
> São fixos (não citam o arquivo nem a variável do achado) e não entram nas métricas.

| Categoria / subgrupo | Recomendação |
|---|---|
| `SQL_INJECTION` | Use prepared statements com parâmetros vinculados (mysqli::prepare + bind_param ou PDO::prepare + execute) e nunca concatene dados da requisição na consulta; escapes como mysqli_real_escape_string e addslashes não protegem valores fora de aspas. |
| `XSS` | Escape toda saída com htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') no momento de imprimir; strip_tags e filter_var com FILTER_SANITIZE_* não substituem esse escape. |
| `COMMAND_INJECTION` | Evite executar comandos do sistema com dados da requisição; se for inevitável, valide o valor contra uma lista fixa e passe cada argumento por escapeshellarg (escapeshellcmd ainda permite injetar argumentos). |
| `CODE_INJECTION` | Não passe dados da requisição para eval, assert, create_function nem para chamadas dinâmicas (call_user_func, $funcao(), callbacks); escolha a função a partir de uma lista fixa (in_array estrito, match ou switch). |
| `FILE_INCLUSION` | Não monte o caminho de include/require com dados da requisição; escolha o arquivo num mapa fixo ou numa lista permitida (in_array estrito, match ou switch), porque basename sozinho ainda permite incluir qualquer arquivo do diretório. |
| `PATH_TRAVERSAL` | Não use dados da requisição direto no caminho do arquivo: aplique basename ao nome ou resolva o caminho com realpath e confira com str_starts_with se ele está dentro do diretório permitido. |
| `CREDENCIAL_HARDCODED` | Tire o segredo do código e dos arquivos versionados: leia-o de variável de ambiente (getenv) ou de um cofre de segredos e troque a credencial que ficou exposta. |
| `CRIPTO_INSEGURA` (geral) | Use as APIs criptográficas atuais do PHP: password_hash/password_verify para senhas e openssl_encrypt com AES-256-GCM, chave fora do código e IV aleatório a cada cifragem. |
| `CRIPTO_INSEGURA`: hash fraco de senha | Guarde senhas com password_hash (bcrypt ou Argon2) e confira com password_verify; md5, sha1 e outros hashes rápidos, mesmo com salt, não servem para senhas. |
| `CRIPTO_INSEGURA`: algoritmo/modo fraco | Troque DES, 3DES, RC2, RC4, Blowfish, o modo ECB e as funções mcrypt_* por AES-256-GCM via openssl_encrypt; no RSA, use OPENSSL_PKCS1_OAEP_PADDING. |
| `CRIPTO_INSEGURA`: IV/chave fixos | Gere um IV novo a cada cifragem com random_bytes(openssl_cipher_iv_length($cifra)) e guarde-o junto do texto cifrado; mantenha a chave fora do código (variável de ambiente ou cofre). |

## Pendências

- [x] Regras de ajuste de severidade
- [x] Nível de confiança
- [x] Whitelist
- [x] Critério de correspondência → [metodologia-avaliacao.md](metodologia-avaliacao.md)
- [x] Recomendação de correção pré-definida para cada categoria; na categoria 8, um texto por subgrupo (decidido em
  26/10/2026) → "Recomendações pré-definidas" acima
- [x] Decisões de detecção das categorias 7 e 8 → "Decisões de detecção das categorias 7 e 8" acima
- [x] Fórmula do score, incluindo o peso da severidade e da confiança → "Score de segurança" acima
- [x] Revisar com o usuário as interpretações 7 a 16 de "Decisões de detecção das categorias 7 e 8" (tarefa 02): decididas
  ou aceitas por ele em 27/10/2026 (coluna "Status" da tabela)
- [x] A whitelist vale nas categorias de fluxo 1 a 6 (fixture `whitelist/todas-categorias.php` e
  `WhitelistCategoriesTest`); regex e `in_array` sem `true` ficam como limitação conhecida → "Whitelist" acima
