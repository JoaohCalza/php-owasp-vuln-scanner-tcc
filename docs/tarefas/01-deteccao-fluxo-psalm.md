# Tarefa 01 — Detecção por fluxo de dados (categorias 1–6): Psalm + regras próprias

## Seu papel

Você é um engenheiro de software sênior especializado em análise estática de segurança para PHP. Vai implementar o
coração do algoritmo deste TCC: a detecção das vulnerabilidades que dependem de **fluxo de dados (source → sink)**,
inclusive entre arquivos. Os resultados serão comparados experimentalmente com uma IA. Por isso **precisão,
determinismo, reprodutibilidade e aderência estrita ao escopo documentado** valem mais do que cobrir casos extras.

## Leia antes de escrever código

1. `CLAUDE.md`: contexto, regras e convenções do projeto.
2. `docs/escopo-vulnerabilidades.md`: **fonte de verdade** (sources, sinks, sanitizers, proteção parcial, whitelist,
   severidade, confiança e score).
3. `docs/formato-saida.md`: o JSON que o algoritmo gera. É o mesmo formato exigido da IA e não pode mudar.
4. `docs/metodologia-avaliacao.md`: um achado por sink; matching por arquivo + linha ±3 + categoria.
5. `docs/arquitetura.md`: pipeline e estrutura.
6. `src/` (núcleo), `bin/analyze` (CLI dos experimentos) e `app/UploadAnalysis.php` (como a web chama o núcleo).

Se algo nos docs conflitar com este prompt, **os docs vencem**. Aponte o conflito no relatório final.

## Estado atual

- **Prontos:** `Finding`, `Location`, `AnalysisResult` (deduplica por categoria+arquivo+linha e calcula o score) e
  `SecurityScore`. Em `src/Enum/`: `Category` (CWEs aceitos, OWASP por CWE, severidade base, `isTaintFlow()`),
  `Severity` (com `downgrade()`), `Confidence` e `Detector` (`PSALM`, `PHPSTAN`, `REGRA_PROPRIA`).
- **`src/Analyzer.php`:** chama as ferramentas, mas o laço tem só um `TODO`, e a saída delas é descartada.
- **`src/Tool/PsalmRunner.php` e `PhpStanRunner.php`:** `run()` devolve `[]`. `ProcessRunner` executa processos sem shell.
  Pelo contrato de `ToolInterface`, o runner só executa e devolve a saída bruta; interpretar e classificar é papel do algoritmo.
- **`src/Rule/RuleInterface.php`:** contrato das regras próprias. Nenhuma regra existe ainda.
- **`config/psalm.xml`:** modelo com o marcador `{{DIRETORIO}}`. **Bug conhecido:** `<ignoreFiles>` aponta para
  `{{DIRETORIO}}/vendor`, e o Psalm aborta ("Could not resolve config path") quando a pasta não existe. Use `allowMissingFiles="true"`.
- **Interface web (`app/`, `views/`, `public/`):** pronta. Exibe achados, detector, origem → sink e score. Não precisa
  mudar, mas deve continuar funcionando.
- **Versões fixadas no `composer.lock`:** Psalm 6.20.1, PHPStan 2.3.2, nikic/php-parser 5.x e PHPUnit 11.
- **Ambiente:** `docker compose up -d`. Rode tudo dentro do container: `docker compose exec -T app <comando>`. O PHP do host
  é 8.4 e **não** serve para validar.

## Fatos já medidos (spike com Psalm 6.20.1, 26/10/2026)

Comando: `php vendor/bin/psalm -c <config> --taint-analysis --output-format=json --no-cache --no-progress --root=<projeto>`,
com o diretório de trabalho fora do projeto. Num projeto de 5 arquivos levou cerca de 3 s. Saída `2` = há issues,
`0` = sem issues, `1` = erro de configuração.

**Formato da saída:**
- É uma lista de issues com `type, message, file_name, file_path, line_from, line_to, column_from, snippet,
  selected_text, taint_trace, ...`. O `file_name` vem relativo ao `--root`.
- O `taint_trace` é uma lista de nós `{label, file_name, line_from, ...}`. **O nó 0 é abstrato** (`label: "$_GET"`, sem
  arquivo). A primeira source concreta é o primeiro nó com `file_name` (ex.: `$_GET['id']` em `cross.php:5`).

**Já funciona sem ajuste:**
- **Os 6 sinks do arquivo de fumaça** (ver "Critérios de aceite").
- **Fluxo entre arquivos:**
  - função definida em outro arquivo;
  - método estático em outro arquivo;
  - variável global definida antes de um `include` e usada no arquivo incluído.
- **Sinks:** `unlink`, `highlight_file`, `move_uploaded_file` (destino), `copy`, `pg_query`, `popen`, `proc_open`,
  crase, `pcntl_exec`, `call_user_func`, `$fn()`, `printf`, `print_r`, `exit`.
- **Sources:** `$_GET`, `$_POST`, `$_COOKIE` e `$_REQUEST`. `getenv()` e `$argv` **não** são sources (correto, porque estão
  fora do escopo).
- **Whitelist:**
  - **Não reportados** (o Psalm estreita o tipo para literais): `in_array(..., true)` com array literal, `switch` com
    literais e mapa fixo (`$pages[$_GET['q']] ?? 'home.php'`).
  - **Reportados**, como o escopo exige: `in_array` sem `true` e validação com `preg_match`.

**Lacunas (o Psalm padrão não reporta, mas o escopo exige):**

| Caso | Comportamento do Psalm | O que fazer |
|---|---|---|
| `getallheaders()`, `file_get_contents('php://input')`, `$_FILES[...]['name']`, `$_SERVER` com chave controlável (`HTTP_*`, `REQUEST_URI`, `QUERY_STRING`, `PHP_SELF`, `PATH_INFO`) | não são sources | Adicionar sources (stubs com `@psalm-taint-source input` e/ou plugin Psalm com `AddTaintsInterface`). Chaves não controláveis (ex.: `DOCUMENT_ROOT`) continuam **não** sendo source |
| `scandir`. Conferir também `fopen`, `file`, `file_get_contents`, `file_put_contents`, `rename`, `mkdir`, `rmdir`, `opendir`, `show_source`, `is_file`/`file_exists` | `scandir` não é sink | Stubs com `@psalm-taint-sink file` para o que faltar |
| `PDO::query` (objeto tipado ou não) e `SQLite3::query`/`exec`. Conferir também `PDO::exec`, `PDO::prepare` com concatenação, `mysqli::query`/`multi_query`/`real_query`, `mysqli_multi_query`, `mysqli_real_query`, `pg_send_query` | não reportados | Stubs com `@psalm-taint-sink sql`. Teste o caso realista (`$pdo` criado num arquivo incluído) e documente o limite quando o tipo do objeto é desconhecido |
| `assert($str)` e callbacks de `array_map`/`usort`/similares vindos da source | não reportados | Stubs com `@psalm-taint-sink eval` / `callable` |
| `mysqli_real_escape_string`, `escapeshellcmd`, `basename` em `include` | tratados como sanitizer completo; o achado **some** | O escopo manda **reportar com severidade −1** (proteção parcial). Sugestão: stub que deixa o taint passar (`@psalm-flow`) e marcação da proteção parcial no pós-processamento |
| `addslashes`, `PDO::quote`, `filter_var(..., FILTER_SANITIZE_*)` | reportados, sem sinal de proteção parcial | Detectar a função no `taint_trace` (ou na AST) e aplicar severidade −1 |
| `strip_tags` | gera só `TaintedTextWithQuotes`, sem `TaintedHtml` | Tratar como XSS com proteção parcial (−1) |
| `echo` de dado sujo | gera `TaintedHtml` **e** `TaintedTextWithQuotes` na mesma linha | Um único achado XSS |

Reproduza esses casos antes de implementar e transforme cada um num fixture de teste.

## O que implementar

### 1. Execução do Psalm (`PsalmRunner`)
- Gere a config de cada análise a partir de `config/psalm.xml` num arquivo temporário **fora** da pasta do projeto,
  registre os stubs e o plugin próprios e apague a config no final.
- Execute via `ProcessRunner` (sem shell) com `--taint-analysis --output-format=json --no-cache --no-progress`,
  `--root` igual ao projeto e diretório de trabalho fora dele.
- Saída `0` ou `2` é sucesso. Qualquer outra lança exceção com o stderr; a web já grava isso como análise com status ERRO.
- Exponha a saída bruta. A coluna `analises.saida_psalm` já existe; ligue-a no `app/AnalysisRepository.php` se for simples.
- **Segurança (obrigatório):** o código analisado **nunca** pode ser executado nem configurar a ferramenta.
  - Nunca use `psalm.xml`, `composer.json`, `vendor/autoload.php` ou plugins que venham do projeto analisado.
  - Escreva um teste com um fixture "armadilha": `vendor/autoload.php` e `psalm.xml` que criariam um arquivo-marcador se
    fossem executados. Prove que nada roda.
  - O extrator da web já ignora `vendor/`, mas a CLI dos experimentos recebe pastas diretamente.

### 2. Sources, sinks e sanitizers próprios
- Stubs (ex.: `config/psalm/stubs/*.phpstub`) e, se precisar, um plugin Psalm em `src/Psalm/` (namespace `Tcc\Psalm`).
- **Comente que são regras próprias executadas pelo motor do Psalm.**
- A lista completa sai de `docs/escopo-vulnerabilidades.md`, seções 1 a 6. Nada fora dela.

### 3. Conversão issue → `Finding` (algoritmo próprio)
- Crie um mapeador próprio (ex.: `src/Tool/PsalmIssueMapper.php`), separado do runner.
- Mapeamento: `TaintedSql` → `SQL_INJECTION`/89 · `TaintedHtml`, `TaintedTextWithQuotes` → `XSS`/79 · `TaintedShell` →
  `COMMAND_INJECTION`/78 · `TaintedEval` → `CODE_INJECTION`/95 · `TaintedCallable` → `CODE_INJECTION`/94 ·
  `TaintedInclude` → `FILE_INCLUSION`/98 · `TaintedFile` → `PATH_TRAVERSAL`/22.
- **Os demais tipos** (`TaintedHeader`, `TaintedSSRF`, `TaintedUnserialize`, `TaintedLdap`, `TaintedCookie`, ...) estão fora
  do escopo: descarte-os e conte-os num log de depuração.
- **Sink:** `file_name` + `line_from`, com caminho relativo à raiz e `/` como separador.
- **Origem:** o primeiro nó do `taint_trace` que tem `file_name`.
- **Descrição:** uma frase curta em português, gerada pelo algoritmo e não copiada da mensagem em inglês do Psalm.
  Ex.: "`$_GET['id']` (cross.php:5) chega a `mysqli_query` sem sanitização adequada".
- **Detector:** `PSALM`. **Confiança:** `ALTA` (taint confirmado).
- **Severidade:** a base da categoria, descendo **1 nível** (no máximo 1) se houver proteção parcial no caminho.

### 4. Pós-processamento (algoritmo próprio)
- Filtre ou adicione sources de `$_SERVER` conforme as chaves controláveis do escopo.
- Detecte a proteção parcial (ver tabela) e aplique o downgrade.
- `include` com dado sujo é sempre `FILE_INCLUSION`. Se o mesmo sink também gerar `PATH_TRAVERSAL`, mantenha só `FILE_INCLUSION`.
- XSS duplicado na mesma linha (`TaintedHtml` + `TaintedTextWithQuotes`) vira um único achado.
- Ordene os achados de forma determinística (arquivo, linha, categoria). Duas execuções devem gerar JSON idêntico.

### 5. Recomendações pré-definidas
- Escreva o texto fixo de recomendação das **8 categorias** (em português, 1–2 frases, prático), num único lugar do
  núcleo. A tarefa 02 vai reutilizá-los.
- Marque a pendência como resolvida em `docs/escopo-vulnerabilidades.md`, listando os textos.

### 6. `Analyzer`
- Troque o `TODO` por uma integração em que cada ferramenta tem seu mapeador. Deixe o encaixe pronto para o PHPStan (tarefa 02).
- `src/` continua sem depender de web ou banco.
- `bin/analyze` deve imprimir exatamente o formato de `docs/formato-saida.md`.

### 7. Testes (PHPUnit, dentro do container)
- Crie `phpunit.xml.dist`, com testes unitários (mapeador alimentado com JSON do Psalm gravado, rápido) e de integração
  (Psalm de verdade sobre projetos-fixture, num grupo próprio).
- Fixtures em `tests/Fixtures/<caso>/` com o resultado esperado. Cubra:
  - cada sink do escopo (positivo) e cada sanitizer completo (negativo);
  - cada proteção parcial (positivo com severidade −1);
  - cada padrão de whitelist (negativo), mais `in_array` frouxo e `preg_match` (positivos);
  - cada source do escopo, e `getenv`/`$argv`/chave não controlável de `$_SERVER` (negativos);
  - **fluxo entre arquivos:** função, método estático, método de instância com objeto injetado, global via `include`,
    `include` aninhado em 2 níveis e `require_once` de arquivo de config.
- Crie `tests/Fixtures/smoke/index.php` com **exatamente** o conteúdo do anexo abaixo.
- Em `docs/arquitetura.md`, troque a pendência "Verificar como o Psalm trata as proteções parciais" por uma seção
  "Cobertura medida do Psalm": o que funciona, o que foi complementado por regra própria e o que ficou como limitação.

## Restrições

- Não implemente as categorias 7 e 8 (tarefa 02), as métricas (tarefa 03) nem a IA (tarefa 05).
- Não mude o formato de saída, os nomes das categorias nem o escopo. Se algo do escopo não for viável, documente como
  limitação e avise. **Não** reduza o escopo em silêncio.
- Sem suporte a frameworks, sem second-order. Sources somente as do escopo.
- Código em inglês e PSR-12; comentários e docs em português. Deixe claro no código o que é regra própria e o que vem
  da ferramenta.
- Não faça commit sem o usuário pedir.

## Critérios de aceite

1. `docker compose exec -T app php bin/analyze tests/Fixtures/smoke` gera JSON válido com **exatamente 6 achados**:
   `SQL_INJECTION` L14, `XSS` L17, `COMMAND_INJECTION` L20, `CODE_INJECTION` L23, `FILE_INCLUSION` L26 e
   `PATH_TRAVERSAL` L29.
   - Todos com `origem` preenchida, severidade base e confiança `ALTA`.
   - **Nenhum** achado nas linhas 39–53, que são os casos seguros.
   - As linhas 9, 32 e 35 (credencial e cripto) ficam para a tarefa 02.
2. `docker compose exec -T app vendor/bin/phpunit` passa inteiro.
3. Toda linha da tabela de lacunas está resolvida ou documentada como limitação, com justificativa.
4. Duas execuções seguidas sobre o mesmo projeto geram JSON byte a byte idêntico.
5. Enviar o `smoke` zipado pela interface web mostra os 6 achados no relatório.
6. O teste "armadilha" prova que nenhum código do projeto analisado é executado.

## Relatório final (para o usuário)

Inclua: o que foi feito, a lista de arquivos, as decisões tomadas, as limitações encontradas (com exemplo de código), a
saída dos testes e as perguntas em aberto.

## Anexo — `tests/Fixtures/smoke/index.php`

```php
<?php
/*
 * Arquivo de TESTE do analisador (TCC). Contém de propósito uma vulnerabilidade de cada uma das
 * 8 categorias do escopo e alguns casos seguros, que NÃO devem ser reportados.
 * Não publique nem execute este código em servidor real.
 */

// 7. Credencial hardcoded (CWE-798)
$dbPassword = 'S3nh@Forte2026';
$conn = mysqli_connect('localhost', 'root', $dbPassword, 'loja');

// 1. SQL Injection (CWE-89)
$id = $_GET['id'];
$result = mysqli_query($conn, "SELECT * FROM produtos WHERE id = $id");

// 2. XSS refletido (CWE-79)
echo 'Olá, ' . $_GET['nome'];

// 3. Command Injection (CWE-78)
system('ping -c 1 ' . $_POST['ip']);

// 4. Code Injection (CWE-95)
eval('$total = ' . $_GET['expr'] . ';');

// 5. File Inclusion (CWE-98)
include $_GET['page'] . '.php';

// 6. Path Traversal (CWE-22)
readfile('uploads/' . $_GET['file']);

// 8. Criptografia insegura: hash fraco de senha (CWE-916)
$senhaHash = md5($_POST['senha']);

// 8. Criptografia insegura: algoritmo/modo fraco (CWE-327)
$cifrado = openssl_encrypt('dados', 'des-ecb', getenv('APP_KEY'));

// --- Casos SEGUROS (não devem ser reportados) ---

// Prepared statement
$stmt = mysqli_prepare($conn, 'SELECT * FROM produtos WHERE id = ?');
mysqli_stmt_bind_param($stmt, 'i', $_GET['id']);

// Saída escapada
echo htmlspecialchars($_GET['nome'], ENT_QUOTES, 'UTF-8');

// Whitelist com in_array estrito
$pagina = $_GET['p'];
if (in_array($pagina, ['home', 'sobre'], true)) {
    include $pagina . '.php';
}

// Senha com password_hash
$hashSeguro = password_hash($_POST['senha'], PASSWORD_DEFAULT);
```
