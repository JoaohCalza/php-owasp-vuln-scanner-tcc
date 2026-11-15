# Análise de sensibilidade: localização tolerante (`gabarito-v1-sensibilidade`)

> Gerado por `bin/sensitivity` a partir de `metricas/gabarito-v1/decisoes.csv` e do mapeamento revisado à mão `sensibilidade/localizacao-tolerante.json`. Regra na seção 7.10 da metodologia, definida em 2026-11-15, **depois** dos resultados estritos. O resultado oficial continua sendo o de `gabarito-v1` (regra estrita).

**Regra:** Análise de sensibilidade, definida depois dos resultados estritos (docs/metodologia-avaliacao.md, seção 7.10). Nas categorias de fluxo (1 a 6), um achado conta para o item do gabarito se apontar o sink do item (fim) ou a linha em que o dado não confiável é inserido, sem a proteção necessária, na string ou estrutura que chega a esse sink (meio), desde que o caminho até o sink do item esteja comprovado no código. A leitura da fonte (início), cópias, repasses e a linha de um filtro não contam. O primeiro achado reclassificado de um item que era FN vira VP; os demais, e os de um item que já era VP, viram duplicatas (nem VP nem FP). Categorias 7 e 8, regras de escopo e gabarito não mudam. Vale para as duas abordagens e para todos os projetos.

## 1. Resultado geral

| Abordagem | Recorte | Regra | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|---|
| Algoritmo | TOTAL | estrita | 161 | 37 | 60 | 0,813 | 0,729 | 0,768 |
| Algoritmo | TOTAL | tolerante | 161 | 37 | 60 | 0,813 | 0,729 | 0,768 |
| IA (claude-opus-5-5) | TOTAL | estrita | 217 | 18 | 4 | 0,923 | 0,982 | 0,952 |
| IA (claude-opus-5-5) | TOTAL | tolerante **(mudou)** | 219 | 3 | 2 | 0,986 | 0,991 | 0,989 |

## 2. Por fonte

| Abordagem | Recorte | Regra | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|---|
| Algoritmo | DVWA | estrita | 16 | 4 | 8 | 0,800 | 0,667 | 0,727 |
| Algoritmo | DVWA | tolerante | 16 | 4 | 8 | 0,800 | 0,667 | 0,727 |
| Algoritmo | Mutillidae | estrita | 39 | 28 | 35 | 0,582 | 0,527 | 0,553 |
| Algoritmo | Mutillidae | tolerante | 39 | 28 | 35 | 0,582 | 0,527 | 0,553 |
| Algoritmo | NIST SARD | estrita | 37 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| Algoritmo | NIST SARD | tolerante | 37 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| Algoritmo | Projeto próprio | estrita | 69 | 5 | 17 | 0,932 | 0,802 | 0,863 |
| Algoritmo | Projeto próprio | tolerante | 69 | 5 | 17 | 0,932 | 0,802 | 0,863 |
| IA (claude-opus-5-5) | DVWA | estrita | 22 | 17 | 2 | 0,564 | 0,917 | 0,698 |
| IA (claude-opus-5-5) | DVWA | tolerante **(mudou)** | 24 | 2 | 0 | 0,923 | 1,000 | 0,960 |
| IA (claude-opus-5-5) | Mutillidae | estrita | 72 | 1 | 2 | 0,986 | 0,973 | 0,980 |
| IA (claude-opus-5-5) | Mutillidae | tolerante | 72 | 1 | 2 | 0,986 | 0,973 | 0,980 |
| IA (claude-opus-5-5) | NIST SARD | estrita | 37 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | NIST SARD | tolerante | 37 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | Projeto próprio | estrita | 86 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | Projeto próprio | tolerante | 86 | 0 | 0 | 1,000 | 1,000 | 1,000 |

## 3. Por faixa

| Abordagem | Recorte | Regra | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|---|
| Algoritmo | P | estrita | 49 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| Algoritmo | P | tolerante | 49 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| Algoritmo | M | estrita | 33 | 4 | 11 | 0,892 | 0,750 | 0,815 |
| Algoritmo | M | tolerante | 33 | 4 | 11 | 0,892 | 0,750 | 0,815 |
| Algoritmo | G | estrita | 79 | 33 | 49 | 0,705 | 0,617 | 0,658 |
| Algoritmo | G | tolerante | 79 | 33 | 49 | 0,705 | 0,617 | 0,658 |
| IA (claude-opus-5-5) | P | estrita | 49 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | P | tolerante | 49 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | M | estrita | 42 | 17 | 2 | 0,712 | 0,955 | 0,816 |
| IA (claude-opus-5-5) | M | tolerante **(mudou)** | 44 | 2 | 0 | 0,957 | 1,000 | 0,978 |
| IA (claude-opus-5-5) | G | estrita | 126 | 1 | 2 | 0,992 | 0,984 | 0,988 |
| IA (claude-opus-5-5) | G | tolerante | 126 | 1 | 2 | 0,992 | 0,984 | 0,988 |

## 4. Por categoria

| Abordagem | Recorte | Regra | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|---|
| Algoritmo | SQL_INJECTION | estrita | 17 | 0 | 16 | 1,000 | 0,515 | 0,680 |
| Algoritmo | SQL_INJECTION | tolerante | 17 | 0 | 16 | 1,000 | 0,515 | 0,680 |
| Algoritmo | XSS | estrita | 53 | 20 | 29 | 0,726 | 0,646 | 0,684 |
| Algoritmo | XSS | tolerante | 53 | 20 | 29 | 0,726 | 0,646 | 0,684 |
| Algoritmo | COMMAND_INJECTION | estrita | 17 | 2 | 10 | 0,895 | 0,630 | 0,739 |
| Algoritmo | COMMAND_INJECTION | tolerante | 17 | 2 | 10 | 0,895 | 0,630 | 0,739 |
| Algoritmo | CODE_INJECTION | estrita | 10 | 1 | 1 | 0,909 | 0,909 | 0,909 |
| Algoritmo | CODE_INJECTION | tolerante | 10 | 1 | 1 | 0,909 | 0,909 | 0,909 |
| Algoritmo | FILE_INCLUSION | estrita | 13 | 0 | 1 | 1,000 | 0,929 | 0,963 |
| Algoritmo | FILE_INCLUSION | tolerante | 13 | 0 | 1 | 1,000 | 0,929 | 0,963 |
| Algoritmo | PATH_TRAVERSAL | estrita | 10 | 2 | 2 | 0,833 | 0,833 | 0,833 |
| Algoritmo | PATH_TRAVERSAL | tolerante | 10 | 2 | 2 | 0,833 | 0,833 | 0,833 |
| Algoritmo | CREDENCIAL_HARDCODED | estrita | 29 | 12 | 0 | 0,707 | 1,000 | 0,829 |
| Algoritmo | CREDENCIAL_HARDCODED | tolerante | 29 | 12 | 0 | 0,707 | 1,000 | 0,829 |
| Algoritmo | CRIPTO_INSEGURA | estrita | 12 | 0 | 1 | 1,000 | 0,923 | 0,960 |
| Algoritmo | CRIPTO_INSEGURA | tolerante | 12 | 0 | 1 | 1,000 | 0,923 | 0,960 |
| IA (claude-opus-5-5) | SQL_INJECTION | estrita | 33 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | SQL_INJECTION | tolerante | 33 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | XSS | estrita | 78 | 15 | 4 | 0,839 | 0,951 | 0,891 |
| IA (claude-opus-5-5) | XSS | tolerante **(mudou)** | 80 | 0 | 2 | 1,000 | 0,976 | 0,988 |
| IA (claude-opus-5-5) | COMMAND_INJECTION | estrita | 27 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | COMMAND_INJECTION | tolerante | 27 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | CODE_INJECTION | estrita | 11 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | CODE_INJECTION | tolerante | 11 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | FILE_INCLUSION | estrita | 14 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | FILE_INCLUSION | tolerante | 14 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | PATH_TRAVERSAL | estrita | 12 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | PATH_TRAVERSAL | tolerante | 12 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | CREDENCIAL_HARDCODED | estrita | 29 | 3 | 0 | 0,906 | 1,000 | 0,951 |
| IA (claude-opus-5-5) | CREDENCIAL_HARDCODED | tolerante | 29 | 3 | 0 | 0,906 | 1,000 | 0,951 |
| IA (claude-opus-5-5) | CRIPTO_INSEGURA | estrita | 13 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | CRIPTO_INSEGURA | tolerante | 13 | 0 | 0 | 1,000 | 1,000 | 1,000 |

## 5. Por tipo de fluxo (só recall é definido; FP não têm item)

| Abordagem | Recorte | Regra | VP | FN | Recall |
|---|---|---|---|---|---|
| Algoritmo | mesmo_arquivo | estrita | 120 | 26 | 0,822 |
| Algoritmo | mesmo_arquivo | tolerante | 120 | 26 | 0,822 |
| Algoritmo | entre_arquivos | estrita | 41 | 34 | 0,547 |
| Algoritmo | entre_arquivos | tolerante | 41 | 34 | 0,547 |
| IA (claude-opus-5-5) | mesmo_arquivo | estrita | 146 | 0 | 1,000 |
| IA (claude-opus-5-5) | mesmo_arquivo | tolerante | 146 | 0 | 1,000 |
| IA (claude-opus-5-5) | entre_arquivos | estrita | 71 | 4 | 0,947 |
| IA (claude-opus-5-5) | entre_arquivos | tolerante **(mudou)** | 73 | 2 | 0,973 |

## 6. Achados reclassificados (15)

| Abordagem | Projeto | Achado | Item | Ponto | Efeito | Cadeia comprovada |
|---|---|---|---|---|---|---|
| IA | dvwa | `modules/lookup/source/v2.php:21` | V18 | meio | FN → VP | $_POST['id'] (só mysqli_real_escape_string, que não protege HTML) colado em $html (L21) -> modules/lookup/index.php L68 {$html} em $page['body'] -> dvwaHtmlEcho (L80) -> echo de dvwa/includes/dvwaPage.inc.php L380 |
| IA | dvwa | `modules/lookup/source/v2.php:43` | V18 | meio | FP → duplicata | Ramo SQLite: mesmo $id colado em $html (L43) -> lookup/index.php L68 -> dvwaHtmlEcho -> echo L380 |
| IA | dvwa | `modules/lookup/source/v4.php:20` | V18 | meio | FP → duplicata | $_REQUEST['id'] sem proteção colado em $html (L20) -> lookup/index.php L68 -> dvwaHtmlEcho -> echo L380 |
| IA | dvwa | `modules/lookup/source/v4.php:47` | V18 | meio | FP → duplicata | Ramo SQLite: $_REQUEST['id'] colado em $html (L47) -> lookup/index.php L68 -> dvwaHtmlEcho -> echo L380 |
| IA | dvwa | `modules/lookup/session-input.php:14` | V19 | meio | FN → VP | $_POST['id'] gravado em $_SESSION['id'] (L12) e colado em $page['body'] na mesma requisição (L14) -> dvwaSourceHtmlEcho (L28) -> echo de dvwa/includes/dvwaPage.inc.php L486 |
| IA | dvwa | `modules/greeting/source/v2.php:11` | V18 | meio | FP → duplicata | $_GET['name'] com str_replace('<script>') contornável colado em $html (L11) -> greeting/index.php L51 -> dvwaHtmlEcho (L64) -> echo L380 |
| IA | dvwa | `modules/greeting/source/v3.php:11` | V18 | meio | FP → duplicata | $_GET['name'] com preg_replace de 'script' contornável (L8) colado em $html (L11) -> greeting/index.php L51 -> dvwaHtmlEcho (L64) -> echo L380 |
| IA | dvwa | `modules/greeting/source/v4.php:8` | V18 | meio | FP → duplicata | $_GET['name'] sem proteção colado em $html (L8, fonte e montagem na mesma linha) -> greeting/index.php L51 -> dvwaHtmlEcho -> echo L380 |
| IA | dvwa | `modules/pages/file3.php:12` | V18 | meio | FP → duplicata | $_SERVER['HTTP_X_FORWARDED_FOR'] colado em $page['body'] (L12); file3.php é incluído por modules/pages/index.php L36 (include($file)) -> dvwaHtmlEcho (L42) -> echo L380 |
| IA | dvwa | `modules/pages/file3.php:15` | V18 | meio | FP → duplicata | $_SERVER['HTTP_USER_AGENT'] colado em $page['body'] (L15) -> pages/index.php L36 -> dvwaHtmlEcho -> echo L380 |
| IA | dvwa | `modules/pages/file3.php:17` | V18 | meio | FP → duplicata | $_SERVER['HTTP_REFERER'] colado em $page['body'] (L17) -> pages/index.php L36 -> dvwaHtmlEcho -> echo L380 |
| IA | dvwa | `modules/pages/file3.php:19` | V18 | meio | FP → duplicata | $_SERVER['HTTP_HOST'] colado em $page['body'] (L19) -> pages/index.php L36 -> dvwaHtmlEcho -> echo L380 |
| IA | dvwa | `modules/tokens/source/v2.php:100` | V18 | meio | FP → duplicata | $_SERVER['PHP_SELF'] (controlável por PATH_INFO) colado no atributo action em $html (L100) -> modules/tokens/index.php L41 -> dvwaHtmlEcho (L61) -> echo L380 |
| IA | dvwa | `modules/tokens/source/v4.php:56` | V18 | meio | FP → duplicata | $_SERVER['PHP_SELF'] colado no atributo action em $html (L56; o htmlentities da L59 protege só $message) -> tokens/index.php L41 -> dvwaHtmlEcho -> echo L380 |
| IA | dvwa | `modules/tokens/source/v4.php:102` | V18 | meio | FP → duplicata | $_SERVER['PHP_SELF'] colado no atributo action em $html (L102) -> tokens/index.php L41 -> dvwaHtmlEcho -> echo L380 |

## 7. Candidatos examinados sem mudança

| Abordagem | Projeto | Achados | Motivo |
|---|---|---|---|
| ALGORITMO | mutillidae | includes/log-visit.php:19, index.php:249, set-up-database.php:83, :1433, :1445 | São sinks (echo do FormatError) de outras cadeias, não meio nem fim de um item. O dado só chegaria ao HTML dentro da mensagem de erro do MySQL (texto do SGBD, convenção do gabarito) ou a variável de diagnóstico é indefinida/fixa. |
| ALGORITMO | mutillidae | ajax/lookup-pen-test-tool.php:157, webservices/rest/ws-cors-echo.php:100, :115, ws-login.php:114, ws-user-account.php:124, :167, :235, :274, :287 | Respostas JSON (Content-Type application/json): não são XSS pela convenção do gabarito nem meio de outro item. |
| ALGORITMO | mutillidae | jwt.php:74 | O token impresso é gerado no servidor (generateJWT), sem dado do usuário. |
| ALGORITMO | mutillidae | webservices/soap/lib/nusoap.php:910, :3850, :4393, :8186 | Outras cadeias (QUERY_STRING em comentário de depuração de resposta text/xml; eval de código gerado de WSDL remoto, fora do escopo). Nenhuma é meio ou fim do V66, que vem do PHP_SELF montado em webDescription() (L5513, L5601) e impresso na L3859. |
| ALGORITMO | proprio-g-01 | public/suggest.php:16 | Resposta JSON; o FN V7 (src/Service/Renderer.php:23) é outra cadeia. |
| ALGORITMO | proprio-g-02 | src/Infra/Http/Response.php:30, src/Infra/Storage/DocumentStorage.php:42, :46 | Resposta JSON com JSON_HEX_TAG; caminho protegido por realpath + str_starts_with. O FN V10 (templates/prontuario/show.php:30) é outra cadeia. |
| ALGORITMO | dvwa | modules/ping/source/v1.php:22, :26 | Casos seguros (validação is_numeric das 4 partes do IP). |
| IA | dvwa | config/config.inc.php:21, modules/tokens/source/v2.php:10 (CREDENCIAL_HARDCODED) | Categoria 7: fora da regra (excluídos pelo escopo, interpretações 8 e 14). |
| IA | mutillidae | webservices/includes/ws-authenticate-jwt-token.php:17 (CREDENCIAL_HARDCODED) | Categoria 7: fora da regra (valor padrão de getenv, interpretação 8). |
