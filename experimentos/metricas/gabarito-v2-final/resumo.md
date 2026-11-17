# Análise de sensibilidade: localização tolerante (`gabarito-v2-final`)

> Gerado por `bin/sensitivity` a partir de `metricas/gabarito-v2/decisoes.csv` e do mapeamento revisado à mão `sensibilidade/localizacao-tolerante-v2.json`. Regra na seção 7.10 da metodologia, definida em 2026-11-15, **depois** dos resultados estritos. O resultado oficial continua sendo o de `gabarito-v2` (regra estrita).

**Regra:** Análise de sensibilidade, definida depois dos resultados estritos (docs/metodologia-avaliacao.md, seção 7.10). Nas categorias de fluxo (1 a 6), um achado conta para o item do gabarito se apontar o sink do item (fim) ou a linha em que o dado não confiável é inserido, sem a proteção necessária, na string ou estrutura que chega a esse sink (meio), desde que o caminho até o sink do item esteja comprovado no código. A leitura da fonte (início), cópias, repasses e a linha de um filtro não contam. O primeiro achado reclassificado de um item que era FN vira VP; os demais, e os de um item que já era VP, viram duplicatas (nem VP nem FP). Categorias 7 e 8, regras de escopo e gabarito não mudam. Vale para as duas abordagens e para todos os projetos.

**Regra de contagem aplicada às duas colunas** (`sensibilidade/escape-entre-aspas.json`, 54 achados neutros): Quando um escape de SQL (mysqli_real_escape_string, PDO::quote ou addslashes) é aplicado a um valor que entra entre aspas na consulta, o gabarito marca o ponto como caso seguro. Como a regra de detecção reporta toda proteção parcial sem analisar o contexto, um achado nesse ponto é neutro: não conta como acerto nem como falso positivo. Vale para as duas abordagens e para todos os projetos (só há ocorrências no bWAPP). A coluna "estrita" é o resultado oficial com essa regra; a "tolerante" soma a localização tolerante.

## 1. Resultado geral

| Abordagem | Recorte | Regra | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|---|
| Algoritmo | TOTAL | estrita | 246 | 57 | 68 | 0,812 | 0,783 | 0,797 |
| Algoritmo | TOTAL | tolerante | 246 | 57 | 68 | 0,812 | 0,783 | 0,797 |
| IA (claude-opus-5-5) | TOTAL | estrita | 302 | 25 | 12 | 0,924 | 0,962 | 0,942 |
| IA (claude-opus-5-5) | TOTAL | tolerante **(mudou)** | 304 | 10 | 10 | 0,968 | 0,968 | 0,968 |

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
| Algoritmo | bWAPP | estrita | 85 | 20 | 8 | 0,810 | 0,914 | 0,859 |
| Algoritmo | bWAPP | tolerante | 85 | 20 | 8 | 0,810 | 0,914 | 0,859 |
| IA (claude-opus-5-5) | DVWA | estrita | 22 | 17 | 2 | 0,564 | 0,917 | 0,698 |
| IA (claude-opus-5-5) | DVWA | tolerante **(mudou)** | 24 | 2 | 0 | 0,923 | 1,000 | 0,960 |
| IA (claude-opus-5-5) | Mutillidae | estrita | 72 | 1 | 2 | 0,986 | 0,973 | 0,980 |
| IA (claude-opus-5-5) | Mutillidae | tolerante | 72 | 1 | 2 | 0,986 | 0,973 | 0,980 |
| IA (claude-opus-5-5) | NIST SARD | estrita | 37 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | NIST SARD | tolerante | 37 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | Projeto próprio | estrita | 86 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | Projeto próprio | tolerante | 86 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | bWAPP | estrita | 85 | 7 | 8 | 0,924 | 0,914 | 0,919 |
| IA (claude-opus-5-5) | bWAPP | tolerante | 85 | 7 | 8 | 0,924 | 0,914 | 0,919 |

## 3. Por faixa

| Abordagem | Recorte | Regra | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|---|
| Algoritmo | P | estrita | 49 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| Algoritmo | P | tolerante | 49 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| Algoritmo | M | estrita | 33 | 4 | 11 | 0,892 | 0,750 | 0,815 |
| Algoritmo | M | tolerante | 33 | 4 | 11 | 0,892 | 0,750 | 0,815 |
| Algoritmo | G | estrita | 164 | 53 | 57 | 0,756 | 0,742 | 0,749 |
| Algoritmo | G | tolerante | 164 | 53 | 57 | 0,756 | 0,742 | 0,749 |
| IA (claude-opus-5-5) | P | estrita | 49 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | P | tolerante | 49 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | M | estrita | 42 | 17 | 2 | 0,712 | 0,955 | 0,816 |
| IA (claude-opus-5-5) | M | tolerante **(mudou)** | 44 | 2 | 0 | 0,957 | 1,000 | 0,978 |
| IA (claude-opus-5-5) | G | estrita | 211 | 8 | 10 | 0,963 | 0,955 | 0,959 |
| IA (claude-opus-5-5) | G | tolerante | 211 | 8 | 10 | 0,963 | 0,955 | 0,959 |

## 4. Por categoria

| Abordagem | Recorte | Regra | VP | FP | FN | Precision | Recall | F1 |
|---|---|---|---|---|---|---|---|---|
| Algoritmo | SQL_INJECTION | estrita | 32 | 2 | 19 | 0,941 | 0,627 | 0,753 |
| Algoritmo | SQL_INJECTION | tolerante | 32 | 2 | 19 | 0,941 | 0,627 | 0,753 |
| Algoritmo | XSS | estrita | 92 | 28 | 33 | 0,767 | 0,736 | 0,751 |
| Algoritmo | XSS | tolerante | 92 | 28 | 33 | 0,767 | 0,736 | 0,751 |
| Algoritmo | COMMAND_INJECTION | estrita | 21 | 2 | 10 | 0,913 | 0,677 | 0,778 |
| Algoritmo | COMMAND_INJECTION | tolerante | 21 | 2 | 10 | 0,913 | 0,677 | 0,778 |
| Algoritmo | CODE_INJECTION | estrita | 12 | 1 | 1 | 0,923 | 0,923 | 0,923 |
| Algoritmo | CODE_INJECTION | tolerante | 12 | 1 | 1 | 0,923 | 0,923 | 0,923 |
| Algoritmo | FILE_INCLUSION | estrita | 14 | 1 | 1 | 0,933 | 0,933 | 0,933 |
| Algoritmo | FILE_INCLUSION | tolerante | 14 | 1 | 1 | 0,933 | 0,933 | 0,933 |
| Algoritmo | PATH_TRAVERSAL | estrita | 14 | 8 | 3 | 0,636 | 0,824 | 0,718 |
| Algoritmo | PATH_TRAVERSAL | tolerante | 14 | 8 | 3 | 0,636 | 0,824 | 0,718 |
| Algoritmo | CREDENCIAL_HARDCODED | estrita | 35 | 15 | 0 | 0,700 | 1,000 | 0,824 |
| Algoritmo | CREDENCIAL_HARDCODED | tolerante | 35 | 15 | 0 | 0,700 | 1,000 | 0,824 |
| Algoritmo | CRIPTO_INSEGURA | estrita | 26 | 0 | 1 | 1,000 | 0,963 | 0,981 |
| Algoritmo | CRIPTO_INSEGURA | tolerante | 26 | 0 | 1 | 1,000 | 0,963 | 0,981 |
| IA (claude-opus-5-5) | SQL_INJECTION | estrita | 51 | 1 | 0 | 0,981 | 1,000 | 0,990 |
| IA (claude-opus-5-5) | SQL_INJECTION | tolerante | 51 | 1 | 0 | 0,981 | 1,000 | 0,990 |
| IA (claude-opus-5-5) | XSS | estrita | 115 | 17 | 10 | 0,871 | 0,920 | 0,895 |
| IA (claude-opus-5-5) | XSS | tolerante **(mudou)** | 117 | 2 | 8 | 0,983 | 0,936 | 0,959 |
| IA (claude-opus-5-5) | COMMAND_INJECTION | estrita | 31 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | COMMAND_INJECTION | tolerante | 31 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | CODE_INJECTION | estrita | 13 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | CODE_INJECTION | tolerante | 13 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | FILE_INCLUSION | estrita | 15 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | FILE_INCLUSION | tolerante | 15 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | PATH_TRAVERSAL | estrita | 15 | 4 | 2 | 0,789 | 0,882 | 0,833 |
| IA (claude-opus-5-5) | PATH_TRAVERSAL | tolerante | 15 | 4 | 2 | 0,789 | 0,882 | 0,833 |
| IA (claude-opus-5-5) | CREDENCIAL_HARDCODED | estrita | 35 | 3 | 0 | 0,921 | 1,000 | 0,959 |
| IA (claude-opus-5-5) | CREDENCIAL_HARDCODED | tolerante | 35 | 3 | 0 | 0,921 | 1,000 | 0,959 |
| IA (claude-opus-5-5) | CRIPTO_INSEGURA | estrita | 27 | 0 | 0 | 1,000 | 1,000 | 1,000 |
| IA (claude-opus-5-5) | CRIPTO_INSEGURA | tolerante | 27 | 0 | 0 | 1,000 | 1,000 | 1,000 |

## 5. Por tipo de fluxo (só recall é definido; FP não têm item)

| Abordagem | Recorte | Regra | VP | FN | Recall |
|---|---|---|---|---|---|
| Algoritmo | mesmo_arquivo | estrita | 171 | 33 | 0,838 |
| Algoritmo | mesmo_arquivo | tolerante | 171 | 33 | 0,838 |
| Algoritmo | entre_arquivos | estrita | 75 | 35 | 0,682 |
| Algoritmo | entre_arquivos | tolerante | 75 | 35 | 0,682 |
| IA (claude-opus-5-5) | mesmo_arquivo | estrita | 196 | 8 | 0,961 |
| IA (claude-opus-5-5) | mesmo_arquivo | tolerante | 196 | 8 | 0,961 |
| IA (claude-opus-5-5) | entre_arquivos | estrita | 106 | 4 | 0,964 |
| IA (claude-opus-5-5) | entre_arquivos | tolerante **(mudou)** | 108 | 2 | 0,982 |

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
| ALGORITMO | bwapp | login.php:44, page_005.php:50, :140, page_050.php:64, :108, page_053.php:97, :141, page_082.php:49, page_083.php:64, :108, page_109.php:83, page_110.php:63, page_129.php:50, :188, page_142.php:49, page_147.php:83, secret_change.php:40, :71, user_activation.php:37, :64, user_extra.php:114, :145, :212, user_new.php:111, :142, :209 | SQL_INJECTION com mysqli_real_escape_string (ou escape mais validação) com o valor entre aspas: são os sinks de casos seguros do gabarito, não meio nem fim de um item. O achado segue a regra de proteção parcial do escopo, que não analisa o contexto (aspas). |
| ALGORITMO | bwapp | page_012.php:34, :45, :58, :66, page_120.php:40, :59 (PATH_TRAVERSAL), page_120.php:59 (XSS), page_072.php:167, page_054.php:240, page_076.php:151, page_093.php:144 | Sinks de casos seguros ($_FILES['name'] com basename aplicado pelo PHP, realpath com contenção, in_array com lista fixa, ramo só alcançado com literal fixo, XSS só alcançado se o caminho do usuário existir no disco). |
| ALGORITMO | bwapp | page_017.php:241, page_066.php:263, page_109.php:264, :320, page_143.php:79, page_147.php:264 | Cadeias que não existem: HTTP_REFERER, HTTP_USER_AGENT ou REQUEST_URI lidos em outra página chegando a dados lidos do banco; nenhum é meio ou fim de um item. |
| ALGORITMO | bwapp | soap/class.nusoap_base.php:192, soap/nusoap.php:192, top_security.php:24 | Categoria 7 (fora da regra): 'token'=>'string' do mapeamento de tipos XSD e mensagem em base64 com nome de segredo. |
| IA | bwapp | login.php:44, page_005.php:50, :140, page_050.php:64, :108, page_052.php:94, page_053.php:97, :141, page_082.php:49, page_083.php:64, :108, page_098.php:97, page_109.php:83, page_110.php:63, page_129.php:50, :188, page_142.php:49, page_147.php:83, secret_change.php:40, :71, user_activation.php:37, :64, user_extra.php:114, :145, :212, user_new.php:111, :142, :209 | SQL_INJECTION com escape entre aspas: sinks de casos seguros, reportados como proteção parcial, como o prompt manda; não são meio nem fim de um item. |
| IA | bwapp | page_012.php:34, :45, :58, :66, page_076.php:151 | Sinks de casos seguros ($_FILES['name'] com basename aplicado pelo PHP; XSS só alcançado se o caminho do usuário existir no disco). |
| IA | bwapp | page_143.php:79, page_130.php:9 | Fora do escopo pelo gabarito: resposta text/xml (regra do Mutillidae) e parâmetro SOAP cujo corpo vem de $HTTP_RAW_POST_DATA, removida no PHP 7. |
