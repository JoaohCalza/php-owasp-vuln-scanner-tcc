# Metodologia de avaliação — ALGORITMO x IA

> Decidido em 23/09/2026. As regras abaixo valem **igualmente** para o algoritmo e para a IA.
> Escopo das categorias avaliadas: [escopo-vulnerabilidades.md](escopo-vulnerabilidades.md) (somente o que está "dentro").

## 0. Ground truth (gabarito)

O **ground truth** é a lista das vulnerabilidades que **realmente existem** em cada projeto de teste (arquivo, linha,
categoria), conferida antes dos experimentos. As respostas do algoritmo e da IA são comparadas com essa mesma lista.
Pode vir de projetos já documentados (DVWA, bWAPP, NIST SARD) e/ou de projetos criados com falhas inseridas de propósito.
Contém **só** vulnerabilidades dentro do escopo.

## 1. Unidade de contagem

**Uma vulnerabilidade = um sink.** Ela é identificada por **arquivo + linha do sink + categoria (CWE do escopo)**.

- Várias sources que chegam ao **mesmo** sink contam como **1** vulnerabilidade.
- O mesmo dado que chega a **sinks diferentes** conta como **uma vulnerabilidade por sink**.
- Nas vulnerabilidades estruturais, o "sink" é:
  - na **7 (Credenciais)**, a linha do **literal** do segredo, mesmo que ele seja usado em outra linha (ex.: a linha
    do `$password = '...'` ou do `const KEY = '...'`, e não a da conexão ou da chamada que o usa);
  - na **8 (Criptografia)**, a linha da **chamada insegura**, mesmo que a cifra ou o IV venham de variável ou
    constante definida em outra linha (ex.: a linha do `md5($senha)` ou do `openssl_encrypt(...)`).

  *Interpretação explicitada em 27/10/2026, coerente com a tarefa 02 ("um segredo = um achado, na linha do
  literal"; na cripto, "sink = a linha da chamada insegura"). A confirmar pelo usuário na revisão do gabarito.*
  *Como o algoritmo cumpre isso (tarefa 02): o PHPStan resolve o VALOR que chega à conexão ou a `openssl_encrypt`, e o
  algoritmo liga o valor à linha do literal no mesmo arquivo (docs/arquitetura.md, "PHPStan e as regras das categorias 7
  e 8"). Um literal cujo uso está em outro arquivo é reportado onde está, se o nome indicar segredo.*
- Quando o fluxo atravessa arquivos, vale a linha do **sink** (onde o dado é usado), e não a da source.

## 2. Correspondência (matching) entre achado e ground truth

Um achado **corresponde** a uma vulnerabilidade do ground truth quando:
1. está no **mesmo arquivo**;
2. a linha está a no máximo **±3 linhas** da linha anotada; e
3. a **categoria** é a mesma (uma das 8 do escopo).

Cada item do ground truth pode ser casado com no máximo um achado. Se houver mais de um candidato, fica o de linha
mais próxima.

## 3. Classificação

| Situação | Contagem |
|---|---|
| Achado corresponde a um item do ground truth | **VP** |
| Achado sem item correspondente | **FP** |
| Item do ground truth sem achado correspondente | **FN** |
| **Local certo, categoria errada** (arquivo e linha batem, categoria não) | **1 FP + 1 FN** na métrica principal, **e** registrado numa tabela à parte ("erro de classificação") |
| **Duplicata** (mais de um achado casando com o mesmo item) | **1 VP**, e as repetições são **ignoradas**. O número de duplicatas é registrado como métrica secundária (ruído) |
| Achado de categoria **fora do escopo** (ex.: IA reporta CSRF) | **Ignorado** nas métricas e registrado à parte como "fora do escopo" |

## 4. Métricas

Métricas principais, por abordagem (algoritmo, IA), por categoria e no total:

- **Precision** = VP / (VP + FP)
- **Recall** = VP / (VP + FN)
- **F1-Score** = 2 · P · R / (P + R)
- Números absolutos de **VP, FP e FN**

Métricas secundárias:
- Erros de classificação (local certo, categoria errada)
- Duplicatas
- Achados fora do escopo
- **Correspondência entre abordagens:** vulnerabilidades encontradas por ambas, só pelo algoritmo, só pela IA, por nenhuma
- **Degradação:** métricas por faixa de tamanho e complexidade do projeto e por tipo de fluxo (mesmo arquivo x entre arquivos)

## 5. Decisões de 26/10/2026: faixas, dataset e protocolo da IA

> Tomadas com o usuário antes das tarefas 03, 04 e 05. Cada tarefa completa esta seção com os detalhes de
> implementação, sem mudar as decisões.

### 5.1 Faixas de tamanho

Contadas em linhas dos arquivos PHP analisados (o mesmo conjunto de arquivos que o algoritmo e a IA recebem), pelo
`bin/project-stats`:

| Faixa | Linhas |
|---|---|
| P | < 500 |
| M | 500 a 5.000 |
| G | > 5.000 |

### 5.2 Composição do dataset (43 projetos)

| Fonte | Quantidade | Faixa | Gabarito |
|---|---|---|---|
| NIST SARD, *PHP Vulnerability Test Suite* | ~36 casos de arquivo único, cada caso é um projeto. Amostra estratificada pelas CWEs do escopo disponíveis no SARD (89, 79, 78, 94/95, 98, 22): 4 vulneráveis + 2 seguros por CWE, só casos cuja source é superglobal HTTP | P | Publicado pelo SARD e conferido contra o escopo |
| DVWA, com commit fixado | 1 projeto; gabarito só nos módulos e níveis do escopo | Medida pelo `bin/project-stats` | Anotado manualmente |
| bWAPP 2.2, com commit fixado | 1 projeto inteiro, sem recorte (199 arquivos, 57.435 linhas) | G | Anotado manualmente a partir da lista oficial de falhas do projeto, conferida no código |
| Projetos próprios | 6, sendo 2 por faixa (~400, ~3.000 e ~6.000–9.000 linhas), com fluxos entre arquivos de 1, 2 e 3+ saltos e iscas (sanitizer correto, prepared statement, whitelist, `md5` fora de contexto de senha) e casos de proteção parcial | P, M e G | Anotado na criação |

- **Revisão de 14/11/2026 (prazo):** os projetos próprios caem de 6 para **4**, com 1 P, 1 M e 2 G
  (`proprio-p-01`, `proprio-m-01`, `proprio-g-01` e `proprio-g-02`). Com o DVWA na faixa M, cada faixa fica com pelo
  menos 2 projetos de vários arquivos, o mínimo para a análise de degradação. No mesmo dia o usuário pediu um
  projeto maior. A geração de um terceiro projeto G próprio (`proprio-g-03`, cerca de 10.000 linhas) foi interrompida
  e descartada. Em seu lugar entrou o **OWASP Mutillidae II** (commit fixado, GPL-3.0), recortado em cerca de 8.000 a
  10.500 linhas para caber no chat da IA e neutralizado como o DVWA, com o rótulo de fonte `Mutillidae`. Ele e o bWAPP são
  os projetos da faixa G que não foram gerados por IA, o que também reduz o viés de familiaridade.
- **bWAPP 2.2** (commit `53bcfdd5` de github.com/raesene/bWAPP, CC BY-NC-ND 4.0), com o rótulo de fonte `bWAPP`: o maior
  projeto do dataset (199 arquivos, 57.435 linhas, faixa G), analisado **inteiro**, sem recorte, inclusive a biblioteca
  NuSOAP que ele traz. Neutralizado com as mesmas regras do DVWA e do Mutillidae (páginas renomeadas para `page_NNN.php`,
  funções, títulos e textos que nomeiam a falha trocados, comentários removidos, numeração de linhas preservada) e com
  a API `mysql_*` (removida no PHP 7.0) portada para `mysqli_*` na mesma linha, como nos casos do SARD. Como a
  licença não permite distribuir versão modificada, a cópia neutralizada não é versionada e é gerada por
  `php bin/prepare-bwapp` (detalhes em [FONTES.md](../experimentos/projetos/FONTES.md), seção 4). Gabarito anotado a
  partir da lista oficial de falhas, por categoria, e conferido no código, com as mesmas regras de escopo: `$_FILES[...]['name']`
  em caminho de arquivo é caso seguro (o PHP já aplica `basename`); respostas XML/JSON não contam como XSS; o cabeçalho
  `Host` é fonte (`HTTP_*`); arquivos que nenhum outro carrega ficam fora (código nunca executado). Resultado: 93 itens
  (SQL 18, XSS 43, comando 4, código 2, inclusão 1, caminho 5, credencial 6, criptografia 14), 35 com fluxo entre
  arquivos, e 95 casos seguros. Decisões registradas em `experimentos/gabaritos/bwapp.json` (observações) e
  `experimentos/mapeamentos/bwapp-revisao/`.
- **Total:** 43 projetos (36 SARD, DVWA, Mutillidae, bWAPP e 4 próprios), 103.228 linhas, 314 itens (110 com fluxo
  entre arquivos) e 200 casos seguros. Resumo por projeto em [experimentos/README.md](../experimentos/README.md).
- **Revisão do gabarito:** o agente propõe; o usuário revisa e aprova **projeto por projeto** e cria a tag
  `gabarito-v1` antes de qualquer execução do algoritmo ou da IA.
- **Revisão de 14/11/2026 (antes do congelamento):** três revisores independentes (agentes Claude Opus 5.5, sem rodar o
  algoritmo nem a IA) conferiram todos os itens e iscas contra o escopo (fonte, sink, caminho, categoria/CWE, origem) e
  buscaram vulnerabilidades faltantes pelos sinks do escopo; as correções foram conferidas no código antes de aplicadas.
  Resultado: DVWA −2 itens (V20, valor padrão de `getenv`; V22, chave só em `openssl_decrypt`), Mutillidae +3 itens
  (upload-file.php:118 XSS, index.php:543 Path Traversal, user-info-xpath.php:219 XSS limítrofe), 10 iscas novas,
  observações corrigidas, e os 254 comentários do `proprio-g-01` removidos (davam pistas; numeração preservada).
  SARD e os outros projetos próprios sem mudança de itens. Total: 221 itens. Ameaça a declarar: os revisores são do mesmo
  modelo avaliado; a aprovação final é do usuário.
- **Gerador dos projetos próprios:** agente Claude Opus 5.5, o **mesmo modelo avaliado** (5.3). Decidido pelo usuário
  em 26/10/2026, entre as opções de gerar com Opus 5.5, Fable 5.1 ou Sonnet 5.5.
- **Ameaça à validade a declarar (tarefa 04):** como gerador e avaliado são o mesmo modelo, a IA pode reconhecer o
  próprio estilo de código e de inserção de falhas (viés de familiaridade), o que tende a favorecê-la nos projetos
  próprios. Mitigação: resultados também separados por fonte (SARD e DVWA não foram gerados por IA), neutralização do
  código e revisão do gabarito pelo usuário.

### 5.3 Protocolo da IA

> **Revisão de 14/11/2026 (protocolo `ia-agente-v2`, prompt `v2`), decidida pelo usuário antes de qualquer consulta.**
> A IA deixa de receber o código colado no chat e passa a rodar como **agente**: o **Claude Code** (CLI, versão
> registrada na transcrição), modelo fixado pelo ID `claude-opus-5-5`, esforço `high`, roda dentro de uma **cópia
> isolada** dos arquivos do projeto (os mesmos do filtro `Tcc\ProjectFiles`), numa pasta fora do repositório e de nome
> neutro (`projeto-<8 hex>`), só com as ferramentas de leitura `Read`, `Grep` e `Glob`, em modo de permissão `dontAsk`
> (qualquer acesso fora da pasta é negado; conferido em 14/11/2026 com uma tentativa de ler o gabarito), sem as
> configurações do usuário, sem servidores MCP e sem sessão salva. O prompt `v2` é o `v1` com três mudanças: a
> introdução (acesso somente leitura aos arquivos), a regra da linha (a numeração real do arquivo) e a seção final, que
> traz só a **lista dos arquivos** com o número de linhas no lugar do código. Motivos: o uso realista de uma IA atual
> para analisar um projeto inteiro é um agente que navega pelos arquivos, e o limite do que cabe numa mensagem deixa de
> excluir projetos grandes (o Mutillidae entra inteiro). Consequências para o artigo: a IA avaliada é um **LLM com
> ferramentas de leitura**, não um LLM com todo o código no contexto; a entrada deixa de ser idêntica byte a byte (cada
> execução escolhe o que ler), e a transcrição completa de cada tentativa é guardada para mostrar o que foi lido. O que
> segue nesta seção vale como antes (uma execução por projeto, 2 novas tentativas de formato, recusa, metadados), exceto
> as linhas "Acesso", "Parâmetros", "Conversa", "Entrada" e "Projeto que não cabe no chat", substituídas por esta
> revisão. Execução: `bin/run-ai-agente` (seção 5.4).
>
> Revisto em 27/10/2026: a consulta passou da API para o **chat do claude.ai, feita à mão**, com uma execução por
> projeto. O modelo continua o mesmo. A implementação por API foi removida do repositório.

| Item | Decisão |
|---|---|
| Modelo | **Claude Opus 5.5**, um modelo só |
| Acesso | **Chat do claude.ai, consulta manual.** Não há chamada por API nem chave: o usuário cola o texto exportado no chat e copia a resposta de volta |
| Parâmetros | **Sem controle.** Temperatura, limite de saída, raciocínio e o prompt de sistema do próprio claude.ai são os da interface e podem mudar sem aviso. O raciocínio estendido (ligado ou desligado) é informado à mão e registrado |
| Conversa | Um **chat novo por projeto** (e por tentativa), **sem Projetos**, com a **memória desligada** e **sem acesso a arquivos**: o código é colado na mensagem. Nada do algoritmo, do gabarito nem o nome do projeto é enviado |
| Execuções | **1 por projeto.** A IA não tem média nem desvio-padrão: a variância dela não foi medida |
| Entrada | **Projeto inteiro numa única mensagem**, a primeira do chat: o prompt `v1` (regras e formato) seguido do código, com os mesmos arquivos que o algoritmo analisa (filtro `Tcc\ProjectFiles`, o mesmo do upload), em ordem alfabética de caminho, cabeçalho `=== arquivo: <caminho> ===` e **linhas numeradas** no formato `  12| código` |
| Projeto que não cabe no chat | O projeto **não é dividido**, para a IA não perder a visão do fluxo entre arquivos. Se o chat não aceitar a mensagem inteira, ou a resposta vier cortada, o projeto é **excluído da comparação e reportado** |
| Formato da resposta | Definido só pela instrução no prompt. **JSON dentro de bloco Markdown é aceito** e contado à parte. Resposta fora do formato → **nova tentativa: o mesmo arquivo exportado num chat novo**, sem corrigir nem comentar a resposta anterior → até 2 novas tentativas → `"achados": []` e falha registrada |
| Recusa do modelo | Recusa explícita registrada à parte (`RECUSA`). Segue a regra das 2 novas tentativas, sempre com o mesmo modelo |
| Metadados | Preenchidos **à mão** no import: modelo, data da consulta e raciocínio estendido (sim ou não). O registro grava também o acesso ("chat claude.ai"), a versão e o hash do prompt, o hash do export, as tentativas, o estado de formato e a data do import |

### 5.4 Protocolo da IA: implementação (tarefa 05, 27/10/2026)

> As decisões da seção 5.3 não mudam. Esta seção descreve como o `bin/run-ai` (código em `src/Evaluation/Ai/`, que não
> importa nada do algoritmo e não tem como falar com a rede) as aplica e as interpretações adotadas onde a decisão
> deixava margem. Comandos em [experimentos/README.md](../experimentos/README.md).

**Fluxo.** (1) `bin/run-ai --export` gera um `<projeto>.md` por projeto. (2) O usuário abre um chat novo do claude.ai
(Claude Opus 5.5), cola o conteúdo do arquivo como a primeira mensagem e copia a resposta para um arquivo. (3)
`bin/run-ai --import <projeto> <arquivo> --raciocinio sim|nao` valida a resposta e grava os arquivos que o `bin/evaluate`
lê. (4) O `bin/run-ai --status` mostra o que está concluído, em andamento e não iniciado.

**Isolamento.** A IA recebe só o prompt versionado e o código dos arquivos do projeto. O exportador lê apenas
`experimentos/projetos/` e `experimentos/ia/`; nunca abre `gabaritos/`, `mapeamentos/`, `saidas/algoritmo/`,
`registros/algoritmo/` nem `metricas/`. O nome do projeto (`sard-NN`, `dvwa`, `proprio-*`, que revelam fonte e faixa) não
vai no texto: o prompt manda escrever `"projeto": "-"`, e o importador preenche o nome depois de validar a resposta (e
força `"abordagem": "IA"`; se a IA escreveu outro valor, isso fica em `avisos_importador`). Se o próprio código do projeto
contém o nome dele (o DVWA tem "dvwa" nos nomes de arquivo), o exportador avisa: é do dataset, não foi acrescentado.
Testes: `tests/Evaluation/Ai/AiIsolationTest.php` e `ExportTest.php`.

**Prompt** (`experimentos/ia/prompts/v1/prompt.md`). Um texto só, porque o chat não tem mensagem de sistema: as regras, o
formato da resposta e, no lugar de `{{PROJETO}}`, o código. O `sha256.json` guarda o hash (`sha256sum prompt.md`), e o
carregamento recusa uma versão cujo arquivo não bate com ele: **uma versão nunca é editada depois de usada**, e mudar o
prompt é criar a `v2` (`php bin/run-ai --prompt v2 --gerar-manifesto`, que nunca sobrescreve um manifesto). A `v1` ainda
não foi usada em nenhuma consulta, então o usuário pode revisá-la (apagando o `sha256.json` e gerando de novo); depois da
primeira consulta ela está congelada. O prompt passa à IA as mesmas regras de escopo que o algoritmo segue, condensadas de
[escopo-vulnerabilidades.md](escopo-vulnerabilidades.md) (as 8 categorias e seus CWEs em lista fechada, o mapeamento
CWE → OWASP, as fontes, os sinks, os sanitizers e a proteção parcial como **referência**, a whitelist, as decisões das
categorias 7 e 8 e as de 27/10/2026, severidade, confiança, um achado por sink, a regra de linha e a `origem` só nas
categorias 1 a 6) e o schema exato do [formato-saida.md](formato-saida.md). Não contém exemplos do dataset, dicas sobre os
projetos, as recomendações pré-definidas do algoritmo, as heurísticas internas dele nem nada de saída dele, nem pede que o
raciocínio seja escrito na resposta (testes conferem cada um desses pontos, inclusive linha a linha contra o código de
todos os projetos). Interpretações adotadas ao condensar o escopo:

- A **whitelist** (`in_array` estrito com array literal, `switch`/`match` com literais, mapa fixo) protege em qualquer
  categoria de fluxo (1 a 6), e não só em 4 a 6: um valor restrito a literais não carrega dado do usuário.
- **Não há regra de "proteção não reconhecida".** As listas de sanitizers completos e de proteção parcial (severidade −1)
  são referência; para qualquer outra validação (regex, `in_array` sem `true`, `is_numeric`...), **a IA julga** se ela
  impede a exploração naquele sink. É uma diferença deliberada em relação ao algoritmo, que só reconhece as listas: onde o
  algoritmo reporta (regex, `in_array` frouxo), a IA pode decidir que o código está protegido, e isso entra na discussão dos
  FPs e FNs das duas abordagens.
- Categoria 7: arquivos de configuração `.env`, `.env.*`, `.ini`, `.yml`/`.yaml`, `.json` e `config.php` (o `.xml`, o `.neon` e
  o `.conf` saíram do filtro de arquivos); conexões de banco `new PDO`, `new mysqli`, `mysqli_connect`, `mysqli_real_connect`,
  `pg_connect` e `pg_pconnect`; CWEs 259, 798, 260 e 321; formatos conhecidos de segredo "e similares". Categoria 8: CWE-916
  (759 só no `crypt` sem salt), 327, 326 e 329. A linha é a do literal na categoria 7 e a da chamada na categoria 8.
- `$_SESSION`, `getenv()`, `$_ENV`, `$argv` e dados lidos do banco ou de arquivos não são sources.

**Export** (`--export [--projeto a,b] [--saida <pasta>]`). Grava `<pasta>/<projeto>.md`: o prompt com o código no lugar de
`{{PROJETO}}`, os arquivos de `Tcc\ProjectFiles::list()` em ordem de bytes do caminho, cada um com o cabeçalho
`=== arquivo: <caminho> ===` e linhas `  12| código` (4 colunas, mais se o arquivo passar de 9.999 linhas; mesma regra de linhas do
gabarito), separados por uma linha em branco. A saída é **determinística**: só depende do prompt e do código, então os mesmos
bytes geram o mesmo SHA-256, que vai no registro. A pasta padrão é `/ia/export`, a pasta `~/tcc-ia` do usuário montada no
container (`docker-compose.yml`), **fora do repositório**: o exportador recusa gravar dentro dele (caminho relativo, link
simbólico e `..` incluídos). Arquivo que não é UTF-8 válido é convertido de ISO-8859-1 e o aviso vai no registro.

**Consulta no chat** (feita pelo usuário, uma vez por projeto): chat novo; Claude Opus 5.5; **sem Projetos**; **memória
desligada**; sem anexar arquivos; colar o arquivo exportado **inteiro** como a primeira mensagem; copiar a resposta, sem
editá-la, para um arquivo (por exemplo, `/ia/respostas/<projeto>.txt`); anotar se o raciocínio estendido estava ligado.

**Import** (`--import <projeto> <arquivo> --raciocinio sim|nao [--modelo "Claude Opus 5.5"] [--data AAAA-MM-DD] [--recusa]
[--force]`). Cada chamada é **uma tentativa**. A resposta é classificada como recusa (`--recusa`: o usuário diz que o modelo
recusou a tarefa de forma explícita, e o texto não é validado), vazia, fora do formato (`OutputValidator::validateText`) ou
válida (JSON puro, ou a resposta inteira num bloco Markdown, contada à parte como `VALIDO_MARKDOWN`). O texto original da
tentativa é guardado na hora. Resposta aceita: grava a resposta validada (`execucao-1.json`, com `projeto` preenchido), o
texto bruto e o registro. **Resposta não aceita: o comando diz para reenviar o MESMO arquivo exportado num chat novo, sem
corrigir nem comentar a resposta anterior**, e o usuário roda o import de novo com a nova resposta; na **3ª falha** grava
`"achados": []` e o estado final da **última** tentativa (`RECUSA` se foi recusada, `FALHA_FORMATO` nos demais casos). Achados
de categoria fora da lista fechada não invalidam a resposta e ficam no arquivo, para a tabela "fora do escopo". Códigos de
saída: 0 aceita; 1 reenviar; 3 terceira falha gravada; 2 uso incorreto ou erro (nada é gravado). As tentativas em andamento
ficam em `registros/ia/.../execucao-1.pendente.json` e só valem para o mesmo prompt e o mesmo export (se o código do projeto ou
o prompt mudar no meio, o import recusa e pede `--force`). `--force` descarta tudo do projeto e recomeça na tentativa 1; um
projeto já importado não é reimportado sem ele. Se o arquivo exportado existe em `--exportados` (padrão `/ia/export`), o import
confere que ele é o que o prompt e o código atuais geram.

**Registro de cada execução** (`registros/ia/<modelo>/<projeto>/execucao-1.json`; a pasta do modelo é o texto informado sem
espaços e pontos, `claude-opus-5-5`): além de `status_formato` e `tentativas` (contrato da seção 7.8), o acesso ("chat
claude.ai"), o `modelo`, a `data_consulta` e o `raciocinio_estendido` **informados à mão** (e se a data foi o padrão), a versão e
o hash do prompt, o hash do `config.json`, o hash do export (e se foi conferido com o arquivo), a data do import, achados
dentro e fora do escopo, avisos e o detalhe de cada tentativa (resultado, modelo, data, raciocínio, hash e erros).

**Limitações e ameaças à validade** (além da de familiaridade, na seção 5.2): (i) a **variância da IA não foi medida**, porque
há uma execução por projeto; (ii) no protocolo v2 o modelo é fixado pelo ID (`claude-opus-5-5`) e o esforço pela CLI,
mas o **prompt de sistema do Claude Code e a versão servida do modelo não são controlados** e podem mudar entre versões
da CLI; por isso a versão da CLI, o modelo e a transcrição completa de cada tentativa são guardados; (iii) como o agente
escolhe o que ler, a **entrada não é idêntica entre execuções**, e um FN pode vir de um arquivo que ele não abriu (a
transcrição mostra o que foi lido); (iv) SARD, DVWA e **Mutillidae** são públicos, e o modelo pode tê-los visto no treino
(contaminação). Mitigação: neutralização (comentários, nomes e textos que entregam a falha) e resultados separados por
fonte, com os projetos próprios inéditos como contraponto; (v) o código do DVWA e do Mutillidae ainda traz marcas que
permitem reconhecê-los (estrutura de páginas, nomes de classes, dados de exemplo), mesmo neutralizado; (vi) a consulta usa
o plano do usuário (sem API), sujeito a limite de uso: uma execução interrompida pelo limite **não é importada** e é
refeita depois, para não virar falha de formato; (vii) a IA julga as validações fora das listas (regex, `in_array`
frouxo), enquanto o algoritmo as reporta, o que muda os FPs de cada lado; (viii) no Mutillidae, todas as consultas SQL
passam por um único sink (`MySQLHandler`), então a unidade "um sink = um item" conta um só item de SQL Injection para
cerca de 20 caminhos, e achados nas linhas de montagem da consulta contam como FP.

## 6. Formato do gabarito (ground truth)

> Implementado na tarefa 03 (27/10/2026). Um arquivo por projeto, `experimentos/gabaritos/<projeto>.json`, validado
> por `php bin/validate-ground-truth` (classe `Tcc\Evaluation\GroundTruth\GroundTruthValidator`). A estrutura de
> pastas está em [experimentos/README.md](../experimentos/README.md).

```json
{
  "projeto": "proprio-m-02",
  "fonte": "Projeto próprio",
  "versao_gabarito": 1,
  "metricas": { "arquivos": 18, "linhas": 2140, "fluxos_entre_arquivos": 5, "profundidade_include": 2, "faixa": "M" },
  "observacoes": ["upload.php:40 aceita qualquer extensão (fora do escopo)"],
  "vulnerabilidades": [
    { "id": "V1", "categoria": "SQL_INJECTION", "cwe": 89, "arquivo": "src/Repo/UserRepo.php", "linha": 31,
      "entre_arquivos": true, "origem": { "arquivo": "public/user.php", "linha": 7 }, "observacao": "" }
  ],
  "casos_seguros": [
    { "arquivo": "public/busca.php", "linha": 22, "categoria": "XSS", "motivo": "htmlspecialchars com ENT_QUOTES" }
  ]
}
```

| Campo | Obrigatório | Regra |
|---|---|---|
| `projeto` | sim | Igual ao nome do arquivo e da pasta `experimentos/projetos/<projeto>/`. Só minúsculas, dígitos e hífen |
| `fonte` | sim | Texto. É a chave do recorte **por fonte** (mitigação da seção 5.2): use um rótulo fixo por fonte (ex.: `NIST SARD`, `DVWA`, `Projeto próprio`) e deixe os detalhes para `observacoes` |
| `versao_gabarito` | sim | Inteiro ≥ 1. Sobe a cada correção registrada em `gabaritos/CHANGELOG.md` |
| `metricas` | sim, pode ser `null` | Calculado **só** pelo `bin/project-stats <pasta> --gabarito <arquivo> --gravar`, nunca à mão. `null` até lá (aviso no validador). O `bin/evaluate` exige as métricas, porque a faixa entra nas métricas por faixa |
| `observacoes` | não | Lista de textos: vulnerabilidades reais fora do escopo e notas para a discussão dos FPs |
| `vulnerabilidades` | sim, pode ser `[]` | Um item por sink (tabela abaixo). Projeto seguro (ex.: caso seguro do SARD) tem a lista vazia |
| `casos_seguros` | sim, pode ser `[]` | Iscas: `arquivo`, `linha`, `categoria`, `motivo`. São informativos: não entram na contagem, mas marcam os FPs que caem neles (mesmo arquivo e categoria, a ±3 linhas; coluna `caso_seguro` do `decisoes.csv`) |

| Campo do item | Obrigatório | Regra |
|---|---|---|
| `id` | sim | Único no projeto (ex.: `V1`) |
| `categoria`, `cwe` | sim | Uma das 8 categorias e um CWE aceito por ela (mesma tabela de [formato-saida.md](formato-saida.md)) |
| `arquivo`, `linha` | sim | Linha do **sink** (seção 1). Caminho canônico: relativo à raiz do projeto, com `/`, sem `./` nem `//`. O arquivo precisa estar no conjunto analisado (filtro `Tcc\ProjectFiles`, o mesmo do upload e da entrada da IA) e a linha, dentro do arquivo |
| `entre_arquivos` | sim | `true` quando o fluxo source → sink passa por outro arquivo. Nas categorias 7 e 8 é sempre `false` (não há fluxo de dados) |
| `origem` | quando `entre_arquivos` é `true` | `{arquivo, linha}` da source. Opcional nos fluxos no mesmo arquivo; proibida nas categorias 7 e 8, como no formato de saída. Uma origem por item: se várias sources chegam ao mesmo sink, anote a principal (limitação da métrica de acerto da origem) |
| `observacao` | não | Texto livre |

**Erros** (o gabarito não pode ser usado): campo obrigatório ausente ou com tipo errado; `projeto` diferente do nome do
arquivo; categoria fora do escopo; CWE que não pertence à categoria; ids repetidos; dois itens no mesmo sink (arquivo +
linha + categoria); caminho fora da forma canônica; arquivo inexistente ou fora do conjunto analisado; linha fora do
arquivo; `origem` ausente com `entre_arquivos: true`; origem em outro arquivo com `entre_arquivos: false`; `origem` ou
`entre_arquivos: true` nas categorias 7 e 8; caso seguro no mesmo sink de um item; `metricas` incoerentes (faixa ×
linhas, fluxos × itens) ou desatualizadas (diferentes do que o `bin/project-stats` calcula agora).
**Avisos** (não bloqueiam): `metricas` null; campos extras; dois itens da mesma categoria a ±3 linhas um do outro (um
achado entre os dois casa com um só); `entre_arquivos: true` com a origem no mesmo arquivo do sink (aceito quando o
fluxo passa por outro arquivo e volta).

**Métricas do projeto** (`bin/project-stats`, sobre o conjunto de arquivos de `Tcc\ProjectFiles`):

| Métrica | Definição |
|---|---|
| `arquivos` | Arquivos PHP (`.php`, `.phtml`, `.inc`). Arquivos de configuração entram na análise, mas não nesta contagem |
| `linhas` | Linhas desses arquivos PHP, pela regra do analisador léxico do PHP: `\r\n`, `\r` ou `\n` quebram linha, e a quebra no fim do arquivo não conta uma linha a mais (`ProjectFiles::countLines`). É a mesma regra que numera as linhas em todo o trabalho |
| `profundidade_include` | Maior número de níveis de `include`/`require` aninhados a partir de qualquer arquivo, sem repetir arquivo no caminho (ciclos são cortados). Só includes resolvíveis estaticamente: literais, `__DIR__`, `__FILE__`, `DIRECTORY_SEPARATOR`, `dirname()` desses valores e concatenação. Caminho relativo é procurado na pasta do arquivo que inclui e, se não existir, na raiz do projeto; o destino precisa ser um arquivo PHP do conjunto. Includes com variável ou constante do usuário não são resolvidos e aparecem no diagnóstico (stderr) |
| `fluxos_entre_arquivos` | Itens do gabarito com `entre_arquivos: true` |
| `faixa` | Pelas `linhas` (seção 5.1), com limites inclusivos: P < 500; M de 500 a 5.000 (500 e 5.000 são M); G > 5.000 |

**Congelamento e correções:** o gabarito revisado é congelado pela tag `gabarito-v1`, criada pelo usuário. Depois disso,
só se corrige erro comprovado: a correção vale para as duas abordagens, sobe a `versao_gabarito` do projeto e é
registrada em `experimentos/gabaritos/CHANGELOG.md` (data, projeto, itens, motivo). O `metricas.json` de cada avaliação
guarda a versão e o SHA-256 de cada gabarito usado.

## 7. Cálculo das métricas (`bin/evaluate`): convenções da implementação

> Implementado na tarefa 03 (27/10/2026) em `src/Evaluation/` (namespace `Tcc\Evaluation`), que **não** faz parte do
> algoritmo de detecção e não importa nada de `Tcc\Analyzer`, `Tcc\Tool` ou `Tcc\Rule` (há um teste para isso). Onde
> as seções 2 a 4 deixavam margem, foi adotada a leitura mais conservadora, registrada aqui.

### 7.1 Entradas e completude

- O projeto de uma saída é identificado pelo **caminho do arquivo** (`saidas/algoritmo/<projeto>.json`,
  `saidas/ia/<modelo>/<projeto>/execucao-<n>.json`), não pelo campo `projeto` do JSON (a IA pode não saber o nome).
- A comparação só vale sobre o mesmo conjunto de projetos. Se uma abordagem tem saída para algum projeto avaliado, tem
  de ter para todos (para a IA, a `execucao-1` de cada projeto: o protocolo tem uma execução por projeto, seção 5.3) e,
  se um modelo tiver mais de uma execução, as mesmas execuções em todos os projetos. Abordagem sem nenhuma saída
  fica fora, com aviso. Para avaliar só uma parte, a lista é explícita: `--projetos a,b` (e `--modelos`); é o que se faz
  quando um projeto é excluído por não caber no chat (seção 5.3).
- Gabarito inválido, métricas ausentes ou desatualizadas, saída faltando ou fora do formato → a avaliação **para** e
  lista os problemas. Nada é corrigido em silêncio.
- O `bin/evaluate` só lê JSON. Ele não executa o algoritmo nem a IA, e nada do que ele lê ou grava é enviado à IA.

### 7.2 Validação do formato das saídas (`Tcc\Evaluation\Output\OutputValidator`)

Os três casos da tarefa 03:
- **(a) fora do formato** — a resposta inteira não conta: JSON inválido; raiz que não é objeto; `projeto`,
  `abordagem` ou `achados` ausentes ou com tipo errado; e, em qualquer achado de categoria conhecida, campo obrigatório
  ausente, tipo errado (ex.: `"linha": "12"` ou `12.0`), valor fora do enum, CWE que não pertence à categoria, `owasp`
  incoerente com o CWE, `origem` ausente nas categorias 1–6 ou preenchida nas categorias 7–8. Um achado inválido
  invalida a resposta inteira, porque o formato-saida.md trata "campos obrigatórios faltando" como resposta fora do
  formato (para a IA, valem as 2 novas tentativas);
- **(b) fora do escopo** — `categoria` fora da lista fechada, comparada **exatamente** (sensível a maiúsculas:
  `sql_injection` é desconhecida). Não invalida a resposta, os demais campos desse achado não são validados, e ele vai
  para `fora_escopo.csv`;
- **(c) válido**.

Detalhes: `"origem": null` é aceito nas categorias 1–6 (origem não identificada; é o que `Tcc\Finding` gera sem
source) e conta como origem errada na métrica de acerto da origem; nas categorias 7–8, `null` equivale a ausente.
Campos extras não invalidam: são ignorados e registrados como aviso. **Bloco Markdown:** é aceito só quando a resposta
inteira é um único bloco (` ```json ... ``` ` ou ` ``` ... ``` `), e isso é informado (`fromMarkdownBlock`); texto
antes ou depois do bloco deixa a resposta fora do formato. Os arquivos gravados em `saidas/` têm de ser JSON puro.

### 7.3 Matching (seções 2 e 3), passo a passo

1. **Caminhos:** `\` → `/`, barras repetidas colapsadas, `./` e `/` iniciais removidos. Nada mais (`./` ou `..` no meio
   não são resolvidos). Comparação sensível a maiúsculas. Os casos de linha a ±3 e caminho diferente em que um caminho
   é sufixo do outro numa fronteira de pasta (ex.: `portal/lib/a.php` e `lib/a.php`) vão para `quase_acertos.csv`, só
   para auditoria: **não** mudam a contagem. *Correção de 15/11/2026: antes bastava o mesmo nome de arquivo, o que
   casava pastas diferentes (`modules/lookup/source/v2.php` com `modules/ping/source/v2.php`) e gerou 33 quase acertos
   falsos no DVWA; VP, FP e FN não mudaram.*
2. **Candidatos:** pares (item g, achado f) com o mesmo arquivo, a mesma categoria e |linha_f − linha_g| ≤ 3.
3. **Atribuição um-para-um gulosa:** pares ordenados por (distância, ordem de g no gabarito, ordem de f na saída); o par
   vira VP quando g e f ainda estão livres. É a regra especificada; em configurações raras (dois itens da mesma
   categoria a até 6 linhas um do outro) ela pode casar menos pares que um emparelhamento máximo. O validador do
   gabarito avisa quando há itens da mesma categoria a ±3 linhas.
4. **Duplicata:** achado restante que é candidato de um g já casado. Não é FP; o g de referência é o candidato mais
   próximo (empate: o primeiro do gabarito).
5. **Erro de classificação:** achado restante com algum g no mesmo arquivo, a ±3 linhas, de outra categoria → FP
   (na categoria do achado) e uma linha em `erros_classificacao.csv`, com o g mais próximo (empate: o primeiro do
   gabarito). O registro é feito mesmo quando esse g foi casado por outro achado (coluna
   `item_casado_por_outro_achado`); se o g ficou sem par, ele também é FN.
6. **Demais achados** → FP. **Itens sem par** → FN.
7. **Categoria desconhecida** → fora das métricas (`fora_escopo.csv`).

### 7.4 Métricas e divisão por zero

- Precision = VP / (VP + FP); Recall = VP / (VP + FN); **F1 = 2·VP / (2·VP + FP + FN)**. Esta forma do F1 é igual a
  2·P·R / (P + R) sempre que P e R existem e P + R > 0. Nos casos-limite ela não esconde falhas: vale 0 quando há erros
  e nenhum acerto (ex.: a abordagem não reportou nada num projeto com itens) e só fica indefinida quando
  VP = FP = FN = 0.
- **Divisão por zero → `null`**: precision sem nenhum achado no recorte; recall sem nenhum item no recorte. No
  `resumo.md` aparece "—"; no CSV, célula vazia; no `metricas.json`, `null`.
- Totais, categorias, faixas e fontes somam as contagens dos projetos (micro). Nenhuma métrica é média de projetos.

### 7.5 Recortes

- **Por categoria:** VP e FN pela categoria do gabarito; FP pela categoria do achado (um erro de classificação conta
  como FP na categoria reportada e FN na categoria real).
- **Por faixa** (P, M, G, sempre as três linhas) e **por fonte** (valor exato de `fonte`): pela faixa e fonte do
  gabarito do projeto.
- **Por tipo de fluxo** (pelo `entre_arquivos` do gabarito): só VP, FN e recall. Os FPs não têm tipo de fluxo no
  gabarito; são informados à parte pela origem que o próprio achado declara (`fp_por_origem_do_achado`: origem em outro
  arquivo → linha `entre_arquivos`; origem no mesmo arquivo ou sem origem → linha `mesmo_arquivo`).
- **Acerto da origem:** nos VPs de itens entre arquivos, a origem do achado está no mesmo arquivo e a ±3 linhas da origem
  do gabarito. Taxa = origens corretas / VPs entre arquivos.

### 7.6 Execuções da IA

- O protocolo tem **uma execução por projeto** (`execucao-1`, seção 5.3): a variância da IA não é medida. Com uma
  execução, as tabelas trazem só os valores dela, **sem as linhas `media` e `desvio_padrao`**, e o `resumo.md` não tem "±"
  (a introdução dele diz que a IA tem uma execução por projeto).
- Execução que terminou em falha de formato ou recusa entra com `"achados": []` (todos os itens viram FN), como manda o
  formato-saida.md, e aparece em `formato_ia.csv` e nas observações do `decisoes.csv`.
- O `bin/evaluate` continua aceitando 2 ou mais execuções por projeto (`execucao-2.json`...), mas o protocolo não as usa.
  Se existirem, cada execução `n` é avaliada inteira, e cada recorte ganha as linhas `media` e `desvio_padrao`
  (**amostral**, divisor n − 1; se a métrica for `null` em alguma execução, a média e o desvio também são `null`). O
  algoritmo tem uma execução só.

### 7.7 Concordância entre abordagens e de severidade

- **Por item do gabarito**, contra o algoritmo: ambas, só o algoritmo, só a IA, nenhuma. Com uma execução da IA, o item
  conta como encontrado pela IA quando é VP nessa execução. (Com 2 ou mais execuções, a base principal seria a
  **maioria**: VP em mais da metade delas, e a concordância sairia também por execução, com média e desvio.) Detalhe por
  item em `concordancia.csv`; resumo em `concordancia_resumo.csv`.
- **Severidade:** nos itens que as duas abordagens acertaram, matriz de confusão (linhas = algoritmo, colunas = IA) e
  taxa de concordância (diagonal / total) em `concordancia_severidade.csv`. (Com 2 ou mais execuções, o resumo soma as
  execuções, cada item contando uma vez por execução em que as duas acertaram, e a taxa sai por execução, com média e
  desvio.)

### 7.8 Contrato com o importador da IA (tarefa 05)

O `bin/evaluate` lê, para cada execução, o registro `experimentos/registros/ia/<modelo>/<projeto>/execucao-<n>.json`
(o importador grava outros campos, que são ignorados aqui; o protocolo tem só a `execucao-1`):

| Campo | Valores |
|---|---|
| `status_formato` | `VALIDO` (JSON puro aceito), `VALIDO_MARKDOWN` (aceito dentro de bloco Markdown), `FALHA_FORMATO` (todas as tentativas fora do formato → `"achados": []`), `RECUSA` (recusa do modelo até a última tentativa → `"achados": []`) |
| `tentativas` | Inteiro ≥ 1: respostas importadas na execução (a original e até 2 novas tentativas) |

Registro ausente ou ilegível não impede a avaliação: o status fica desconhecido (`sem_registro`) e há um aviso. Status
de falha com achados na saída gera aviso. Para validar e extrair a resposta, o importador reutiliza
`Tcc\Evaluation\Output\OutputValidator::validateText()` (que usa `JsonExtractor`).

**Como o `bin/run-ai --import` preenche o contrato** (seção 5.4): `tentativas` conta as **respostas importadas** (1 a 3: a
original e até 2 novas tentativas, cada uma o mesmo arquivo exportado num chat novo). `status_formato` é o da **última**
tentativa: `VALIDO` ou `VALIDO_MARKDOWN` se ela foi aceita; senão `RECUSA`, quando a última foi uma recusa explícita
(`--recusa`), e `FALHA_FORMATO` nos demais casos (JSON inválido ou fora do formato, resposta vazia). Em `RECUSA` e
`FALHA_FORMATO` a saída tem `"achados": []`. Enquanto a execução não termina (a tentativa falhou, mas ainda restam
tentativas), o importador não grava a saída nem o registro da execução, só o texto bruto de cada tentativa e o estado
`execucao-1.pendente.json`; o `bin/evaluate` trata isso como saída ausente (a avaliação para e lista o que falta, como na
seção 7.1).

### 7.9 Saídas (`experimentos/metricas/<rotulo>/`)

| Arquivo | Conteúdo |
|---|---|
| `resumo.md` | Tabelas prontas para o artigo (vírgula decimal, "—"; "média ± dp" só se a IA tiver 2 ou mais execuções) e avisos |
| `por_projeto.csv`, `por_categoria.csv`, `por_faixa.csv`, `por_fluxo.csv`, `por_fonte.csv` | Métricas por recorte, por abordagem e execução (+ `media`/`desvio_padrao`, só com 2 ou mais execuções da IA) |
| `concordancia.csv`, `concordancia_resumo.csv`, `concordancia_severidade.csv` | Seção 7.7 |
| `secundarias.csv`, `formato_ia.csv` | Duplicatas, erros de classificação, fora do escopo, FPs em casos seguros, quase acertos; estado de formato da IA |
| `erros_classificacao.csv`, `fora_escopo.csv`, `duplicatas.csv`, `quase_acertos.csv` | Uma linha por ocorrência |
| `decisoes.csv` | Uma linha por decisão (cada VP, FP, FN, duplicata e achado fora do escopo), com projeto, abordagem, modelo, execução, id do gabarito, arquivo, linha do gabarito, linha do achado, categoria, resultado, distância, posição do achado na saída e caminho como foi informado |
| `metricas.json` | Convenções, projetos (versão do gabarito, métricas), abordagens e execuções, registros do algoritmo (commit, versões), **SHA-256 de cada entrada**, avisos e as tabelas (menos `decisoes` e `quase_acertos`) |

CSV: RFC 4180, vírgula, UTF-8 sem BOM, ponto decimal com 4 casas, célula vazia = `null`, booleanos 1/0. A saída é
determinística: as mesmas entradas geram arquivos idênticos (sem data/hora nem caminhos absolutos).

### 7.10 Análise de sensibilidade: localização tolerante (`bin/sensitivity`, 15/11/2026)

> **Decisão do usuário (15/11/2026): o resultado final fixo do artigo é o da regra estrita.** Com o dataset de 43
> projetos e a regra de contagem da seção 7.11 (decisão de 16/11/2026), o resultado final é o de
> `metricas/gabarito-v2-final/` (coluna "estrita"): algoritmo F1 0,797 e IA F1 0,942. Os números do `gabarito-v1`
> (0,768 e 0,952) e do `gabarito-v2` sem a regra (0,765 e 0,903) deixam de ser citados. O artigo **cita os dois** resultados, o estrito como principal e o tolerante desta
> seção ao lado, como análise de sensibilidade, mas conclusões e números finais usam o estrito. Motivos: (i) a regra
> estrita foi definida antes do experimento (seção 1, gabarito congelado, prompt v2); (ii) as duas abordagens foram
> projetadas para apontar o **sink**, o ponto onde o dado é usado: o algoritmo (taint do Psalm) reporta no sink por
> construção, e o prompt v2 define o sink como "o ponto onde o dado perigoso é usado: a chamada da função, o `echo`, o
> `include`" e pede "a linha do **sink**" (L28, L40, L134); (iii) a regra estrita não depende de mapeamento manual;
> (iv) a conclusão é a mesma nas duas regras.
>
> **Definida depois dos resultados estritos** do `gabarito-v1`, e declarada assim no artigo. Esta análise só mostra
> quanto do resultado depende da convenção de localização.

**Motivo.** Na validação manual dos erros (15/11/2026), os 15 FP de XSS da IA no DVWA eram XSS reais e no escopo,
apontados na linha em que o dado do usuário é colado no HTML (`$html .= "...{$name}..."`) e não no `echo` central
(`dvwa/includes/dvwaPage.inc.php` L380 e L486, itens V18 e V19), que é o sink pela seção 1 e pelo prompt da IA. A regra
estrita os conta como 15 FP e 2 FN, embora a IA tenha achado as falhas.

**Regra.** Nas categorias de fluxo (1 a 6), um achado conta para o item do gabarito se apontar:

- o **fim**: o sink do item (como na regra estrita); ou
- o **meio**: a linha em que o dado não confiável é inserido, sem a proteção necessária, na string ou estrutura que chega
  ao sink do item (o HTML, a consulta SQL, o comando, o caminho);

desde que o caminho até o sink do item esteja **comprovado no código**. **Não contam:** a leitura da fonte (início; ela
já é avaliada pelo campo `origem`), cópias e repasses da variável e a linha de um filtro. O primeiro achado reclassificado
de um item que era FN vira VP; os demais, e os de um item que já era VP, são duplicatas (nem VP nem FP, seção 3). As
categorias 7 e 8, as regras de escopo e o gabarito **não mudam**. A regra vale para as duas abordagens e os 43 projetos.

**Aplicação.** Todo FP de categoria de fluxo do `decisoes.csv` do `gabarito-v1`, das duas abordagens, foi conferido no
código contra os itens do mesmo projeto e categoria. O mapeamento revisado à mão, com a cadeia comprovada de cada achado
reclassificado e o motivo de cada candidato rejeitado, está em `experimentos/sensibilidade/localizacao-tolerante.json`.
O `bin/sensitivity` confere cada entrada contra as decisões, recalcula a regra estrita e a compara com o `metricas.json`
do rótulo base antes de aplicar o mapeamento, e grava `experimentos/metricas/gabarito-v1-sensibilidade/`.

**Resultado (15 achados reclassificados, todos da IA no DVWA; nenhum do algoritmo):**

| Abordagem | Estrita: VP / FP / FN / F1 | Tolerante: VP / FP / FN / F1 |
|---|---|---|
| Algoritmo | 161 / 37 / 60 / 0,768 | 161 / 37 / 60 / 0,768 |
| IA (claude-opus-5-5) | 217 / 18 / 4 / 0,952 | 219 / 3 / 2 / 0,989 |
| IA no DVWA | 22 / 17 / 2 / 0,698 | 24 / 2 / 0 / 0,960 |

Nenhum FP do algoritmo é meio ou fim de um item: são sinks de outras cadeias (o `echo` do `FormatError` com a mensagem de
erro do SGBD, respostas JSON, o comentário de depuração do NuSOAP em `text/xml`) ou casos seguros. A regra estrita também
tem uma distorção a favor do algoritmo, que esta análise **não** corrige: no V18 do DVWA o algoritmo casou o sink certo
com a origem errada (`$_COOKIE['security']`, validado por lista fixa, caso seguro); a regra estrita não olha a origem.

**Erros da IA por tipo** (conferidos no código em 15/11/2026):

| Tipo | Estrita | Tolerante |
|---|---|---|
| Localização: XSS real apontada onde o dado é colado no HTML, não no `echo` central (DVWA, V18 e V19) | 15 FP + 2 FN | 0 |
| Escopo: segredo real excluído pelas regras (`getenv(...) ?: '...'` no DVWA e no Mutillidae; chave só em `openssl_decrypt` no DVWA) | 3 FP | 3 FP |
| Falha real de detecção (Mutillidae V72 e V74, XSS pelo caminho de exceção, limítrofes; o algoritmo também não achou) | 2 FN | 2 FN |
| **Total** | **22** | **5** |

Os 97 erros do algoritmo (37 FP e 60 FN) são os mesmos nas duas regras.

**Exemplo do erro de localização** (DVWA, módulo `greeting`, variante v3). A IA apontou a linha em que o dado é
**montado na variável**, e não a linha em que ele é **usado de fato** (impresso), que é o sink pela regra:

```
modules/greeting/source/v3.php
  L8   $name = preg_replace('/<(.*)s(.*)c(.*)r(.*)i(.*)p(.*)t/i', '', $_GET['name']);   fonte + filtro contornável
  L11  $html .= "<pre>Hello {$name}</pre>";            ← a IA apontou aqui (montagem na variável)
modules/greeting/index.php
  L51  $page['body'] .= "... {$html} ...";
  L64  dvwaHtmlEcho($page);
dvwa/includes/dvwaPage.inc.php
  L380 echo "<!DOCTYPE html> ... {$pPage['body']} ...";   ← sink do gabarito (V18): onde o dado é usado
```

Resposta da IA: `"arquivo": "modules/greeting/source/v3.php", "linha": 11, "origem": {"linha": 8}`, com a descrição
"$_GET['name'] é refletido no HTML; a regex remove só 'script' e permite atributos de evento como onerror" e a
recomendação "Usar htmlspecialchars com ENT_QUOTES". O diagnóstico (fonte, filtro fraco, categoria e correção) está
certo; só o ponto apontado é a montagem, não o uso. Os outros 14 achados seguem o mesmo padrão (`$html .= ...`,
`$page['body'] .= ...`), e todos chegam ao `echo` da L380 (V18) ou da L486 (V19). O algoritmo, por rastrear o dado
até o sink, aponta o `echo`.

**Limitações do prompt v2 a declarar no artigo** (ele não é alterado: já foi usado nas 43 execuções):

- **Sink com saída centralizada:** o prompt define o sink e a linha do sink, mas não traz exemplo do caso em que o HTML é
  montado numa variável (`$html .= ...`) e impresso depois, em outro arquivo, por um `echo` central. Os 17 erros de
  localização vêm desse caso.
- **Valor padrão do `getenv`:** o "Descarte" da seção 5.1 do prompt diz "leitura por `getenv()` ou `$_ENV`", mas não diz
  explicitamente que o literal usado como valor padrão (`getenv('X') ?: 'literal'`) também é descartado (interpretação 8
  do escopo). Dois dos 3 erros de escopo vêm desse caso. O terceiro (chave só em `openssl_decrypt`) contraria uma regra
  explícita do prompt (só `openssl_encrypt`).
- **Proteção parcial sem contexto:** a lista de proteção parcial de SQL (`mysqli_real_escape_string`, `PDO::quote`,
  `addslashes`) manda reportar com severidade reduzida, sem pedir que se verifique se o valor está entre aspas, embora o
  escopo diga que esses escapes "só protegem dentro de aspas". O gabarito trata o escape entre aspas como seguro (mesmo
  precedente do `LogHandler` do Mutillidae). No bWAPP, isso gerou 28 FP da IA e 26 do algoritmo, nos mesmos pontos.

#### Resultado no `gabarito-v2` (43 projetos, 16/11/2026)

Mapeamento: `experimentos/sensibilidade/localizacao-tolerante-v2.json` (o do v1, sem mudança nas 15 reclassificações,
mais 7 grupos de candidatos do bWAPP examinados sem mudança: nenhum FP das duas abordagens no bWAPP é meio ou fim de um
item). Saída em `experimentos/metricas/gabarito-v2-sensibilidade/`. As decisões dos 42 projetos do `gabarito-v1` são
idênticas no `gabarito-v2` (conferido linha a linha no `decisoes.csv`).

| Abordagem | Estrita: VP / FP / FN / F1 | Tolerante: VP / FP / FN / F1 |
|---|---|---|
| Algoritmo | 246 / 83 / 68 / 0,765 | 246 / 83 / 68 / 0,765 |
| IA (claude-opus-5-5) | 302 / 53 / 12 / 0,903 | 304 / 38 / 10 / 0,927 |
| IA no bWAPP | 85 / 35 / 8 / 0,798 | 85 / 35 / 8 / 0,798 |

Erros da IA por tipo no `gabarito-v2` (conferidos no código em 16/11/2026):

| Tipo | Estrita | Tolerante |
|---|---|---|
| Escape de SQL entre aspas reportado como proteção parcial (bWAPP; o algoritmo errou em 26 desses pontos) | 28 FP | 28 FP |
| Localização (DVWA, V18 e V19) | 15 FP + 2 FN | 0 |
| Caso seguro ou fora do escopo por convenção do gabarito (bWAPP: `$_FILES['name']` ×4, XSS só alcançável se o caminho existir, resposta `text/xml`, SOAP via `$HTTP_RAW_POST_DATA`) | 7 FP | 7 FP |
| Escopo: segredo real excluído pelas regras | 3 FP | 3 FP |
| Falha real de detecção (Mutillidae V72 e V74; bWAPP V33, V35, V42, V48, V49, V60, V69, V72) | 10 FN | 10 FN |
| **Total** | **65** | **48** |

Os 151 erros do algoritmo (83 FP e 68 FN) são os mesmos nas duas regras. Itens não achados por nenhuma abordagem: 5
(DVWA V19, Mutillidae V72 e V74, bWAPP V60 e V72), todos conferidos no código como itens reais.

### 7.11 Regra de contagem: escape de SQL com o valor entre aspas (16/11/2026)

> **Decisão do usuário (16/11/2026), depois da execução do `gabarito-v2`.** Os escapes de SQL da lista de proteção
> parcial (`mysqli_real_escape_string`, `PDO::quote`, `addslashes`) só protegem um valor que entra **entre aspas** na
> consulta; nesse caso o gabarito marca o ponto como caso seguro. Como o escopo e o prompt mandam reportar toda
> proteção parcial com a severidade reduzida, sem analisar o contexto, um achado nesse ponto fica **neutro**: não conta
> como VP nem como FP. Vale para as duas abordagens e para os 43 projetos; só há ocorrências no bWAPP (nos outros 42
> nenhuma abordagem teve FP de SQL). O gabarito não muda (os pontos já eram casos seguros, então nenhum item muda e o
> recall é o mesmo).

- **Lista conferida:** `experimentos/sensibilidade/escape-entre-aspas.json` (54 achados: 28 da IA e 26 do algoritmo,
  nos mesmos pontos menos dois; cada um casado com o caso seguro correspondente). Aplicada por
  `bin/sensitivity --neutros`, que confere cada entrada contra o `decisoes.csv` (índice, arquivo, linha e categoria).
- **Resultado final:** `php bin/sensitivity --rotulo-base gabarito-v2 --mapa experimentos/sensibilidade/localizacao-tolerante-v2.json --neutros experimentos/sensibilidade/escape-entre-aspas.json --rotulo gabarito-v2-final`.
  A coluna "estrita" de `metricas/gabarito-v2-final/` é o resultado oficial; a "tolerante" soma a localização
  tolerante (7.10). Concordância entre abordagens, concordância de severidade e recall por fluxo não mudam (só FP mudam)
  e continuam em `metricas/gabarito-v2/`.
- **Convenção de categoria (corrigida no `bin/sensitivity` em 16/11/2026):** FP na categoria do achado; VP e FN na do
  item, como no `bin/evaluate`. Só muda a única decisão com erro de categoria (bWAPP `page_093.php:144`); a saída do
  `gabarito-v1-sensibilidade` ficou idêntica.

| Abordagem | Final (estrita): VP / FP / FN / P / R / F1 | Com localização tolerante |
|---|---|---|
| Algoritmo | 246 / 57 / 68 / 0,812 / 0,783 / 0,797 | igual |
| IA (claude-opus-5-5) | 302 / 25 / 12 / 0,924 / 0,962 / 0,942 | 304 / 10 / 10 / 0,968 / 0,968 / 0,968 |
| bWAPP: algoritmo × IA | 85/20/8, F1 0,859 × 85/7/8, F1 0,919 | igual |
| Faixa G: algoritmo × IA | F1 0,749 × 0,959 | igual |

Erros da IA no resultado final: 37 (15 FP + 2 FN de localização no DVWA; 7 FP de caso seguro ou fora do escopo por
convenção; 3 FP de escopo; 10 FN de falha real). Tolerante: 20. Algoritmo: 125 (57 FP e 68 FN).

## 8. Pendências

- [x] Formato de resposta exigido → [formato-saida.md](formato-saida.md)
- [x] Protocolo da IA: modelo, acesso, prompt padronizado, número de execuções. Decisões de 26/10/2026 e revisão de
  27/10/2026 (consulta manual pelo chat do claude.ai, uma execução por projeto; seção 5.3); prompt `v1` versionado,
  exportador e importador `bin/run-ai` na seção 5.4 (tarefa 05)
- [ ] Consulta real da IA, à mão no chat do claude.ai: gerar os exports (`bin/run-ai --export`), colar um por chat novo,
  importar as respostas (`--import`) e acompanhar com `--status`. Começar por um projeto pequeno para testar o fluxo e
  registrar, por projeto, o modelo, a data e se o raciocínio estendido estava ligado
- [x] Como enviar projetos que excedem o que o chat aceita → projeto inteiro numa mensagem só; se não couber, é
  excluído e reportado (seções 5.3 e 5.4)
- [x] Datasets com ground truth e faixas de tamanho e complexidade → 43 projetos (36 SARD, DVWA, Mutillidae, bWAPP e 4 próprios),
  314 itens, resumo em [experimentos/README.md](../experimentos/README.md). Falta a aprovação do usuário e a tag `gabarito-v2`
- [x] Formato do arquivo de ground truth → JSON por projeto, seção 6 (validador: `bin/validate-ground-truth`; métricas:
  `bin/project-stats`)
- [x] Script de cálculo automático das métricas → `bin/evaluate`, convenções na seção 7 (execução em lote do
  algoritmo: `bin/run-algorithm`)
