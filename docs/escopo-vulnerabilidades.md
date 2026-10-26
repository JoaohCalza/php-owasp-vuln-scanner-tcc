# Escopo de vulnerabilidades — definição detalhada

> Decidido em 23/09/2026. Referência: OWASP Top 10:2025 (https://top10.owasp.org/2025) e o mapeamento oficial de CWEs.
> Este documento é a base das **regras de detecção**, do **ground truth** dos experimentos e das **categorias
> usadas na comparação com a IA**. A IA deve ser avaliada exatamente nestas 8 categorias.

## Decisões gerais

| Tema | Decisão |
|---|---|
| Mapeamento OWASP | Cada achado recebe **um CWE**, e a categoria OWASP 2025 vem do **mapeamento oficial** desse CWE |
| Sources (entrada não confiável) | **Superglobais HTTP:** `$_GET`, `$_POST`, `$_REQUEST`, `$_COOKIE`, `$_FILES`, `$_SERVER` (chaves controláveis: `HTTP_*`, `REQUEST_URI`, `QUERY_STRING`, `PHP_SELF`, `PATH_INFO`), `php://input` / `getallheaders()` |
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
| 8 | Criptografia insegura | 🟡 Parcial | Hash fraco para senha, algoritmo/modo fraco, IV/chave fixos | Aleatoriedade insegura (CWE-338), validação de certificado TLS (`CURLOPT_SSL_VERIFYPEER => false`, CWE-295), gestão e rotação de chaves |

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
- **Sanitizers:** prepared statement com bind (`bind_param`, `bindValue`, `execute([...])`); cast `(int)`,
  `intval`, `(float)`. **Parcial:** `mysqli_real_escape_string`, `PDO::quote`, `addslashes` (só protegem dentro de
  aspas; em contexto numérico continua vulnerável).
- **Exemplo:** `$id = $_GET['id']; mysqli_query($c, "SELECT * FROM u WHERE id = $id");`

### 2. XSS refletido — CWE-79 · A05
- **Sinks:** `echo`, `print`, `<?= ?>`, `printf`, `vprintf`, `print_r` / `var_dump` com saída direta, `exit` / `die` com string.
- **Sanitizers:** `htmlspecialchars` e `htmlentities` (conferir `ENT_QUOTES` em contexto de atributo), cast
  numérico. **Parcial:** `strip_tags` (não protege dentro de atributos), `filter_var` com `FILTER_SANITIZE_*`.
- **Fora do escopo:** XSS armazenado (second-order) e DOM XSS (JavaScript).
- **Exemplo:** `echo "Olá " . $_GET['nome'];`

### 3. Command Injection — CWE-78 · A05
- **Sinks:** `exec`, `system`, `shell_exec`, `passthru`, `popen`, `proc_open`, operador crase `` `...` ``, `pcntl_exec`.
- **Sanitizers:** `escapeshellarg`. **Parcial:** `escapeshellcmd` (permite injeção de argumentos, CWE-88).
- **Exemplo:** `system("ping -c 1 " . $_POST['ip']);`

### 4. Code Injection — CWE-94 / CWE-95 · A05
- **Sinks:** `eval`, `assert` com string (PHP < 8), `create_function` (PHP 7.x), chamada dinâmica controlada pelo
  usuário: `call_user_func`, `call_user_func_array`, `$func()`, `array_map` / `usort` com callback vindo da source.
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
  `highlight_file` / `show_source`.
- **Sanitizers:** `basename`; `realpath` **seguido de** verificação de prefixo (`str_starts_with` / `strpos === 0`)
  do diretório permitido; whitelist.
- **Exemplo:** `readfile('uploads/' . $_GET['file']);`
- **Observação:** `include` com dado não confiável é classificado como **File Inclusion (5)**, e não aqui, para
  evitar contar o mesmo achado duas vezes.

### 7. Credenciais hardcoded — CWE-798 / CWE-259 · A07 (chave cripto: CWE-321 · A04)
- **Onde procurar:** arquivos `.php` e **arquivos de configuração versionados** (`.env`, `config.php`,
  `*.ini`, `*.yml` / `*.yaml`, `*.json` de config).
- **Padrões:**
  - string literal não vazia atribuída a variável, constante, propriedade ou chave de array cujo nome indique segredo
    (`password`, `passwd`, `pwd`, `pass`, `secret`, `api_key`, `apikey`, `token`, `auth`, `private_key`, `client_secret`);
  - literal passado como senha em `new PDO(...)`, `new mysqli(...)`, `mysqli_connect(...)`, `pg_connect("... password=...")`;
  - formatos conhecidos de segredo: `AKIA[0-9A-Z]{16}` (AWS), `-----BEGIN (RSA |EC )?PRIVATE KEY-----`,
    `ghp_` / `github_pat_`, `sk_live_`, `xox[bp]-` e similares;
  - `.env` versionado com valores preenchidos em chaves de segredo.
- **Descartar:** placeholders (`''`, `changeme`, `your_password_here`, `xxx`, `***`), leitura via `getenv()` / `$_ENV`.
- **Classificação:**
  - literal usado como **chave de cifra** (ex.: argumento `key` de `openssl_encrypt`) → **CWE-321 · A04**;
  - senha em **arquivo de configuração** (`.env`, `*.ini`, `*.yml`, `config.php` com array de config) → **CWE-260 · A02**;
  - o resto (literal em código `.php`) → **CWE-798 / 259 · A07**.

### 8. Criptografia insegura — A04
Três subgrupos:

| Subgrupo | CWE | Padrões | Severidade base |
|---|---|---|---|
| **Hash fraco para senha** | CWE-916, 327, 759 | `md5`, `sha1`, `hash('md5' \| 'sha1' \| 'sha256' \| ...)`, `crypt` sem salt adequado aplicados a um valor de senha (variável ou campo com nome de senha, ou valor gravado ou comparado como senha), em vez de `password_hash` / `password_verify` | Alta |
| **Algoritmo/modo fraco** | CWE-327, 326 | `openssl_encrypt` / `openssl_decrypt` com `des-*`, `des-ede3*`, `rc2-*`, `rc4*`, `bf-*`, `*-ecb`; qualquer `mcrypt_*`; RSA sem OAEP (`openssl_public_encrypt` com `OPENSSL_PKCS1_PADDING`) | Média |
| **IV/chave fixos** | CWE-329, 321 | `openssl_encrypt` com **IV literal** ou IV vazio/constante; chave literal (ver também item 7) | Média |

- **Fora do escopo:** aleatoriedade insegura (`rand` / `mt_rand` / `uniqid` para tokens, CWE-338).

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

---

## Severidade

**Escala:** Crítica > Alta > Média > Baixa.

1. Cada achado começa com a **severidade base** da sua categoria (ou subgrupo, no caso da criptografia), conforme a tabela de resumo.
2. **Única regra de ajuste:** se entre a source e o sink existe uma **proteção parcial**, a severidade **desce 1 nível**
   (Crítica → Alta → Média → Baixa).
   - Proteções parciais: `mysqli_real_escape_string`, `PDO::quote`, `addslashes` (SQLi); `strip_tags`,
     `filter_var` com `FILTER_SANITIZE_*` (XSS); `escapeshellcmd` (Command Injection); `basename` em `include` (File Inclusion).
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

Vale para Code Injection (4), File Inclusion (5) e Path Traversal (6). Estes padrões **neutralizam** o achado:

| Padrão | Exemplo |
|---|---|
| `in_array` **estrito** com array literal | `if (in_array($p, ['home', 'sobre'], true)) { include "$p.php"; }` |
| `switch` / `match` com literais | `$f = match($p) { 'a' => 'a.php', 'b' => 'b.php', default => 'home.php' };` |
| Mapa array fixo (lookup) | `$pages = ['home' => 'home.php']; include $pages[$_GET['p']] ?? 'home.php';` |

**Não** são reconhecidos como whitelist:
- `in_array` sem `true` (a comparação frouxa permite bypass);
- validação por **regex** (`preg_match`). O achado é reportado normalmente. Isso é uma **fonte conhecida de possíveis
  FPs**, a registrar como limitação no artigo.

## Pendências

- [x] Regras de ajuste de severidade
- [x] Nível de confiança
- [x] Whitelist
- [x] Critério de correspondência → [metodologia-avaliacao.md](metodologia-avaliacao.md)
- [ ] Recomendação de correção pré-definida para cada categoria (outubro). Na categoria 8, um texto por subgrupo
  (decidido em 26/10/2026)
- [x] Decisões de detecção das categorias 7 e 8 → "Decisões de detecção das categorias 7 e 8" acima
- [x] Fórmula do score, incluindo o peso da severidade e da confiança → "Score de segurança" acima
