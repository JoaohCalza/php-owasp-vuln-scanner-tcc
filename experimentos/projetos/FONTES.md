# Fontes externas do dataset

> Tarefa 04. Registro de origem, versão, licença e hash de cada fonte externa. Os projetos próprios (`proprio-*`) não têm
> fonte externa. O que liga cada projeto ao caso original (nomes originais, rótulos, alterações e seleção) fica em
> `experimentos/mapeamentos/`, fora desta pasta, para não chegar às ferramentas. Este arquivo (`.md`) também não passa pelo
> filtro de extração, então nunca é enviado ao algoritmo nem à IA.

Downloads feitos em 26/10/2026, numa pasta temporária fora do repositório. Nenhum código baixado foi executado; os arquivos
dos projetos só passaram por `php -l` (PHP 8.3.36, no container `app`).

## 1. NIST SARD: test suite #103, *PHP Vulnerability Test Suite*

| Campo | Valor |
|---|---|
| Página | https://samate.nist.gov/SARD/test-suites/103 |
| Download | https://samate.nist.gov/SARD/downloads/test-suites/2015-10-27-php-vulnerability-test-suite.zip |
| Versão | Test suite #103, casos na versão 1.0.0, submetidos em 27/10/2015 (42.212 casos de arquivo único) |
| Autoria | Bertrand C. Stivalet e Aurelien Delaitre (NIST) |
| SHA-256 do zip | `3407473fc2cfa38eea9216b8a7f22559b656f20ba5f2eb3b6992010265780f8c` (igual ao publicado na página; 167.957.206 bytes) |
| Licença | Aviso de copyright embutido em cada caso ("Copyright 2015 Bertrand STIVALET"): permite usar, copiar, modificar e distribuir para qualquer fim, desde que o aviso e os três parágrafos que o seguem acompanhem todas as cópias. A página do SARD não declara outra licença por caso. **Redistribuição permitida**: o texto integral está em `sard-NN/LICENSE.txt` (arquivo que não passa pelo filtro de extração) |
| Projetos | `sard-01` a `sard-36`, um arquivo `index.php` cada |
| Seleção | Amostra estratificada por CWE com semente fixa. Regra, exclusões, tamanho das pools e lista dos casos em `experimentos/mapeamentos/sard-selecao.json` |
| Gabarito | Rótulo publicado pelo SARD (vulnerável/seguro e CWE) conferido contra o escopo. A linha foi anotada de novo no sink do arquivo neutralizado (o SARD marca a linha seguinte ao comentário `//flaw`, que nem sempre é o sink). Vulnerabilidades reais do escopo que o SARD não rotula entraram também (ver `gabaritos/sard-NN.json`) |

Adaptações aplicadas a todos os casos (registradas, com o SHA-256 do original e do resultado, em
`experimentos/mapeamentos/sard-NN.json`):

1. remoção do comentário de cabeçalho (rótulo e descrição do caso) e de todos os demais comentários;
2. remoção do bloco de licença de dentro do código (o texto vai para `LICENSE.txt` na mesma pasta);
3. variável `$tainted` renomeada para `$value` e literais `'safe1'`/`'safe2'` das whitelists renomeados para
   `'item1'`/`'item2'`;
4. nos casos que usam banco, a API `mysql_*` (removida no PHP 7.0, fora do alvo 7.4+/8.x) foi portada para `mysqli_*`
   na mesma linha, sem mudar a montagem da query nem a sanitização;
5. normalização de espaços (linhas vazias consecutivas reduzidas a uma, espaços no fim da linha removidos) e nome de
   arquivo neutro (`index.php`).

Para reproduzir: baixar o zip, conferir o SHA-256, extrair com proteção contra Zip Slip, aplicar a regra de
`sard-selecao.json` (Python 3, `random.Random(<semente>)`) e as adaptações acima; o resultado deve ter o SHA-256
registrado em `sard-NN.json` (`sha256_neutro`).

## 2. DVWA

| Campo | Valor |
|---|---|
| Repositório | https://github.com/digininja/DVWA |
| Versão | Tag `2.5`, commit `a96943dc1f52f390ee5df72144660636c4b7dd06` (29/01/2025), última versão publicada em 26/10/2026 |
| Download | https://codeload.github.com/digininja/DVWA/zip/a96943dc1f52f390ee5df72144660636c4b7dd06 |
| SHA-256 do zip | `b20ec3f00c09976c0f2353a56bb60ae38d800d0ba3a7d26eb5d750a973423e18` (zip gerado pelo GitHub em 26/10/2026; o GitHub não garante zip idêntico byte a byte, por isso vale também o hash de conteúdo abaixo) |
| SHA-256 do conteúdo | `545d53ccdea2b2d027dd03c470918f2f0d09bfdb355091c58b3c30bd156b3e6d`: SHA-256 da lista `<sha256 do arquivo>  <caminho>` (uma linha por arquivo, ordenada por caminho, com `\n` final) dos 235 arquivos do zip, sem a pasta raiz `DVWA-<commit>/` |
| Licença | GPL-3.0. **Redistribuição permitida** da versão modificada, sob a mesma licença: `dvwa/COPYING.txt` (texto da GPL, sem alteração) e `dvwa/AVISO.txt` (aviso de modificação com data, exigido pela seção 5(a)). A GPL vale só para o conteúdo de `dvwa/`; o resto do repositório é apenas agregado a ele |
| Projeto | `dvwa/`: 44 arquivos passam pelo filtro de extração (43 PHP + `php.ini`), 2.724 linhas pela contagem provisória da tarefa 04; o valor oficial sai do `bin/project-stats` |

Recorte e neutralização (lista completa, arquivo por arquivo e linha por linha, em `experimentos/mapeamentos/dvwa.json`):

1. **Recorte.** Ficaram o núcleo compartilhado (`dvwa/includes/dvwaPage.inc.php`, `config/config.inc.php`, `php.ini`)
   e os seis módulos do escopo, com as quatro variantes de cada. Saíram os módulos fora do escopo, as páginas e
   bibliotecas do núcleo que esses módulos não usam, os arquivos de ajuda, as páginas que mostram a ajuda e o
   código-fonte das variantes, os scripts de solução do exercício, os artefatos do desafio e a infraestrutura do
   repositório (documentação, testes, CI, Docker, CSS, JS, imagens). Assim o gabarito, anotado só nos módulos do escopo
   e no núcleo que eles usam, cobre todo o código entregue às ferramentas.
2. **Configuração.** `config/config.inc.php` é a cópia de `config/config.inc.php.dist`, passo de instalação documentado
   pelo próprio projeto (o `.dist` não passa pelo filtro de extração).
3. **Nomes.** Pastas dos módulos e níveis de segurança trocados por nomes neutros (`modules/<nome>/source/v1.php` a
   `v4.php`, com permutação sorteada por semente); identificadores, títulos, cabeçalhos, nomes de formulário e textos
   que nomeavam a falha, o nível ou o exercício trocados por textos neutros na mesma linha.
4. **Comentários.** Todos os comentários PHP removidos com o tokenizer do PHP, trocados pelo mesmo número de quebras de
   linha. Fins de linha CRLF convertidos para LF.
5. **Numeração preservada.** Nenhuma alteração muda o número de linhas: a linha N de cada arquivo neutralizado
   corresponde à linha N do original. Nenhuma alteração mexe em sources, sinks, sanitizações ou literais secretos.

## 3. OWASP Mutillidae II

| Campo | Valor |
|---|---|
| Repositório | https://github.com/webpwnized/mutillidae |
| Versão | Commit `126a1fdb4ff977f87e980d018f0def477afc3d5d` (24/09/2026), versão 2.12.8 declarada em `src/includes/constants.php` |
| Download | `git clone --depth 1` do repositório e conferência do commit com `git rev-parse HEAD`, em 14/11/2026, numa pasta temporária fora do repositório |
| SHA-256 do conteúdo | `c3e379c2a5046373bef040d997ac28acb9d013156f10610d87d1afbeb3b5e3e0`: SHA-256 da lista `<sha256 do arquivo>  <caminho>` (uma linha por arquivo, ordenada por caminho, com `\n` final) dos 417 arquivos do commit, sem a pasta `.git` e sem pasta raiz |
| Licença | GPL-3.0. **Redistribuição permitida** da versão modificada, sob a mesma licença: `mutillidae/COPYING.txt` (cópia do `LICENSE`, sem alteração) e `mutillidae/AVISO.txt` (aviso de modificação com data, seção 5(a)). A GPL vale só para o conteúdo de `mutillidae/`; o resto do repositório é apenas agregado a ele |
| Projeto | `mutillidae/`: 92 arquivos PHP (`.php` e `.inc`), 24.330 linhas, faixa G, pelo `bin/project-stats` |

Recorte e neutralização (lista completa, arquivo por arquivo e linha por linha, em `experimentos/mapeamentos/mutillidae.json`):

1. **Recorte.** A raiz do projeto é o conteúdo de `src/`. Ficou todo o código PHP da aplicação, inclusive as páginas de
   temas fora do escopo, a biblioteca `webservices/soap/lib/nusoap.php`, `classes/JWT.php` e `set-up-database.php`.
   Saíram só os arquivos que entregam a resposta (`documentation/`, `includes/hints/`, os laboratórios `labs/` com a
   resposta de cada pergunta, `hints-page-wrapper.php`, `includes/pop-up-help-context-generator.php`,
   `classes/YouTubeVideoHandler.php`, o menu `includes/main-menu.php`, rotulado pela vulnerabilidade de cada página, e
   12 páginas que só explicam um exercício) e o que não é código (JS, CSS, imagens, HTML de documentação dos serviços,
   dados em XML/TXT, CI, README e demais arquivos do repositório).
2. **Nomes.** `includes/information-disclosure-comment.php` → `includes/page-comment.php` e
   `client-side-control-challenge.php` → `form-controls.php`, com as referências atualizadas na mesma linha;
   identificadores, títulos, alertas, comentários HTML/JavaScript e atributos que nomeavam a falha ou o exercício trocados
   por textos neutros na mesma linha. Em `set-up-database.php`, os textos de ajuda, os tópicos de dica e os títulos dos
   vídeos gravados no banco (que descreviam a vulnerabilidade de cada página) viraram textos genéricos numerados.
3. **Comentários.** Todos os comentários PHP removidos com o tokenizer do PHP, trocados pelo mesmo número de quebras de
   linha. Fins de linha CRLF convertidos para LF.
4. **Numeração preservada.** Nenhuma alteração muda o número de linhas: a linha N de cada arquivo neutralizado
   corresponde à linha N do original. Nenhuma alteração mexe em sources, sinks, sanitizações ou literais secretos.

## 4. bWAPP

| Campo | Valor |
|---|---|
| Projeto original | bWAPP (*buggy web application*) 2.2, de Malik Mesellem (MME BVBA), aplicação vulnerável de propósito com lista oficial de falhas por página |
| Repositório | https://github.com/raesene/bWAPP (cópia pública do bWAPP 2.2 no GitHub), pasta `app/` |
| Versão | Commit `53bcfdd59c02dcfdbf79e218f0a99c54ff42d799` |
| Download | https://codeload.github.com/raesene/bWAPP/zip/53bcfdd59c02dcfdbf79e218f0a99c54ff42d799, feito pelo `bin/prepare-bwapp` |
| SHA-256 do conteúdo | `486f0eef8a593c789e953008389a3c67ad13dfa6efc82392ab7d177148fbb076`: SHA-256 da lista `<sha256 do arquivo>  <caminho>` (uma linha por arquivo, ordenada por caminho, com `\n` final) dos arquivos de `app/` que passam pelo filtro de extração, **antes** da neutralização. O script recusa um download com outro valor |
| Licença | CC BY-NC-ND 4.0. **Redistribuição da versão modificada não permitida**: a cópia neutralizada `bwapp/` está no `.gitignore` e nunca é versionada. O repositório guarda só o script que a gera (`bin/prepare-bwapp`), o mapeamento de cada mudança e o gabarito. Uso acadêmico, sem fim comercial |
| Projeto | `bwapp/`: 199 arquivos PHP, 57.435 linhas, faixa G, pelo `bin/project-stats` (inclui cerca de 17 mil linhas da biblioteca NuSOAP que o projeto traz) |

Neutralização (sem recorte; lista completa, arquivo por arquivo e linha por linha, em `experimentos/mapeamentos/bwapp.json`,
com o SHA-256 de cada arquivo gerado em `saida_sha256`):

1. **Sem recorte.** Entra todo o código de `app/` que passa pelo filtro de extração (o mesmo conjunto que o algoritmo e a
   IA recebem). Nenhum arquivo foi retirado; o que entregava a falha
   foi neutralizado nos itens abaixo.
2. **Nomes.** As páginas cujo nome identifica a falha (149) foram renomeadas para `page_NNN.php`, numa permutação
   sorteada com semente fixa (2026), e as 64 referências a elas foram atualizadas na mesma linha. Ficaram com o nome
   original só os 34 arquivos da raiz de infraestrutura, cujo nome não identifica falha (`index.php`, `login.php`,
   `functions_external.php` etc.). As funções do projeto que nomeavam a falha (29, ex.: `sqli_check_1`) e duas
   variáveis foram renomeadas para nomes neutros, com todas as chamadas e usos.
3. **Textos.** O `<h1>` e o `<title>` de 135 páginas, que nomeavam a falha, e 44 palavras em textos exibidos e literais
   de mensagem (*SQL injection*, *XSS*, *traversal*, *vulnerable* etc.) foram trocados por textos neutros na mesma linha.
4. **Comentários.** Comentários PHP (tokenizer do PHP) e HTML removidos em 195 arquivos, trocados pelo mesmo número de
   quebras de linha. Fins de linha CRLF convertidos para LF.
5. **API `mysql_*`.** A API `mysql_*` (removida no PHP 7.0, fora do alvo 7.4+/8.x) foi portada para `mysqli_*` na
   mesma linha, a mesma adaptação feita nos casos do SARD (adaptação 4 da seção 1): 84 chamadas em 19 arquivos, entre
   elas `mysql_query($sql, $link)` → `mysqli_query($link, $sql)`, `mysql_select_db($database, $link)` →
   `mysqli_select_db($link, $database)`, `mysql_connect` → `mysqli_connect`, `mysql_fetch_array`/`mysql_num_rows`/
   `mysql_close` → equivalentes `mysqli_*`, `mysql_error()` → `mysqli_error($link)` (`mysqli_connect_error()` na falha
   de conexão) e `mysql_real_escape_string($data)` → `mysqli_real_escape_string($GLOBALS["link"], $data)`. Sem mudar a
   montagem das consultas nem a sanitização. Cada troca, linha a linha, em `porte_mysqli` do mapeamento.
6. **Numeração preservada.** Nenhuma alteração muda o número de linhas: a linha N de cada arquivo neutralizado
   corresponde à linha N do original (conferido pelo script). Nenhuma alteração mexe em sources, sinks, sanitizações ou
   literais secretos.

Para reproduzir: `php bin/prepare-bwapp --forcar` (baixa o zip do commit, confere o SHA-256 do conteúdo, extrai com
proteção contra Zip Slip e aplica a neutralização e o porte). O resultado deve ter os SHA-256 de `saida_sha256` no mapeamento.
Nenhum código baixado foi executado.
