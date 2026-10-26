# Tarefa 02 — Detecção estrutural (categorias 7–8): credenciais hardcoded e criptografia insegura

## Seu papel

Você é um engenheiro de software sênior especializado em análise estática de segurança para PHP. Vai implementar a
detecção das duas categorias **estruturais** do TCC: credenciais hardcoded (7) e criptografia insegura (8). Elas
dependem de padrões no código, e não de fluxo source → sink. Os resultados serão comparados com uma IA. Por isso as
regras precisam ser **explícitas, documentadas, determinísticas e fiéis ao escopo**.

## Pré-requisito

A **tarefa 01** (`docs/tarefas/01-deteccao-fluxo-psalm.md`) precisa estar concluída. Ela entrega o pipeline do `Analyzer`
com mapeadores por ferramenta, as recomendações pré-definidas, a suíte PHPUnit e o fixture `tests/Fixtures/smoke`.
Leia o relatório e o código dela antes de começar. Se a tarefa 01 não estiver pronta, pare e avise o usuário.

## Leia antes de escrever código

`CLAUDE.md`, `docs/escopo-vulnerabilidades.md` (seções 7 e 8, "Severidade", "Confiança" e "Score"),
`docs/formato-saida.md`, `docs/metodologia-avaliacao.md` (o sink das categorias estruturais é a linha do literal ou da
chamada) e `docs/arquitetura.md`. **Os docs são a fonte de verdade.**

## Ambiente

- `docker compose exec -T app <comando>`. O PHP do host (8.4) não serve para validar.
- PHPStan 2.3.2 está fixado no `composer.lock`. `config/phpstan.neon` ainda é só `level: 0`, e `PhpStanRunner::run()` devolve `[]`.

## Decisões ❓ (confirme com o usuário antes de implementar)

Apresente as opções abaixo ao usuário, com a sua recomendação, e registre as respostas em
`docs/escopo-vulnerabilidades.md`. Elas mudam o gabarito e o prompt da IA, então **não podem ficar implícitas**.

1. **Papel do PHPStan.** Recomendado: as regras das categorias 7 e 8 para arquivos `.php` são **regras próprias escritas
   como regras customizadas do PHPStan** (`PHPStan\Rules\Rule`), registradas na config que o `PhpStanRunner` usa.
   - **Vantagem real:** a inferência de tipos do PHPStan resolve literais através de variáveis e constantes. Ex.:
     `$m = 'des-ecb'; openssl_encrypt($d, $m, ...)`, `const KEY = '...'` e constantes de classe aparecem como
     `ConstantStringType`.
   - Isso justifica no artigo o uso da ferramenta como apoio.
   - **Alternativa:** regras só com nikic/php-parser e o PHPStan sem papel. É mais simples, mas perde essa resolução.
2. **Detector exibido.** Recomendado: achados das regras customizadas no PHPStan usam `Detector::PHPSTAN`, e a
   documentação explica que são regras próprias executadas no motor do PHPStan. O scanner de arquivos de configuração
   (sem PHPStan) usa `Detector::REGRA_PROPRIA`.
3. **Chave literal em `openssl_encrypt`.** Ela aparece nos itens 7 (CWE-321) e 8 do escopo. Para não contar o mesmo sink
   em duas categorias, recomendado:
   - chave literal → `CREDENCIAL_HARDCODED`/321;
   - IV literal ou vazio → `CRIPTO_INSEGURA`/329;
   - cifra ou modo fraco → `CRIPTO_INSEGURA`/327.
   - Se cifra fraca e IV fixo estiverem na mesma chamada, é **um** achado `CRIPTO_INSEGURA` (o de maior severidade; em
     empate, CWE-327).
4. **Nomes em português.** A lista de nomes de segredo do escopo é só em inglês. Recomendado incluir `senha`, `chave`,
   `segredo` e `token_api`, porque os projetos do dataset podem ser brasileiros. O usuário decide.
5. **CWE 259 x 798.** Recomendado: 259 quando o nome indica **senha** (`password`, `passwd`, `pwd`, `pass`, `senha`) ou é
   senha de conexão de banco; 798 para os demais segredos e formatos conhecidos; 260 em arquivo de configuração;
   321 em chave de cifra.

## O que implementar

### 1. Credenciais hardcoded (categoria 7)

**Em arquivos `.php`:**
- String literal **não vazia** atribuída a variável, constante (`const`/`define`), propriedade ou chave de array cujo
  nome indique segredo. Use a lista do escopo e a decisão ❓4.
- Literal passado como senha em `new PDO(...)`, `new mysqli(...)`, `mysqli_connect(...)` e `pg_connect("... password=...")`.
- **Um segredo = um achado, na linha do literal.** Se o literal for atribuído a uma variável ou constante e depois usado
  numa conexão (ex.: `$dbPassword = '...'` na L9 e `mysqli_connect(..., $dbPassword, ...)` na L10), reporte só na
  linha do literal. O uso na conexão pode elevar a confiança para `ALTA`. Não gere um segundo achado na linha da chamada.
- Formatos conhecidos em **qualquer** literal: `AKIA[0-9A-Z]{16}`, `-----BEGIN (RSA |EC )?PRIVATE KEY-----`,
  `ghp_`, `github_pat_`, `sk_live_`, `xox[bp]-` e similares do escopo.
- **Descartar:**
  - placeholders (`''`, `changeme`, `your_password_here`, `xxx`, `***` etc.; lista num único lugar);
  - leitura via `getenv()` ou `$_ENV`;
  - comparação ou uso que não seja atribuição de valor (ex.: `if ($x === 'password')`).

**Em arquivos de configuração** (`.env`, `.env.*`, `*.ini`, `*.yml`/`*.yaml`, `*.json` de config, e `config.php` que
retorna array):
- Chave de segredo com valor preenchido → CWE-260.
- Faça isso como `RuleInterface` própria, sem PHPStan, com parsers simples e robustos. Linha = a linha do valor.

**Classificação:** siga a decisão ❓5.
- **Confiança `ALTA`:** formato conhecido, PEM ou senha literal em conexão de banco.
- **Confiança `MEDIA`:** heurística por nome.
- **Severidade:** `ALTA`.

### 2. Criptografia insegura (categoria 8)

| Subgrupo | Detectar | CWE | Severidade | Confiança |
|---|---|---|---|---|
| Hash fraco de senha | `md5`, `sha1`, `hash('md5' \| 'sha1' \| 'sha256' \| ...)` e `crypt` sem salt adequado aplicados a um valor **de senha** (variável, propriedade, chave de array ou campo com nome de senha, ou resultado gravado ou comparado como senha) | 916 (759 sem salt, 327 se preferir) | `ALTA` | `MEDIA` (contexto heurístico) |
| Algoritmo/modo fraco | `openssl_encrypt`/`openssl_decrypt` com cifra `des-*`, `des-ede3*`, `rc2-*`, `rc4*`, `bf-*` ou `*-ecb` (case-insensitive, resolvida por tipo constante); qualquer `mcrypt_*`; `openssl_public_encrypt` **sem** o 4º argumento (o padrão é `OPENSSL_PKCS1_PADDING`) ou com `OPENSSL_PKCS1_PADDING` | 327 / 326 | `MEDIA` | `ALTA` |
| IV fixo | 5º argumento de `openssl_encrypt` literal, constante ou vazio | 329 | `MEDIA` | `ALTA` |

- `md5`/`sha1` **fora** do contexto de senha (checksum, cache, ETag) **não** é reportado. Teste isso.
- `password_hash`/`password_verify` nunca são reportados.
- Sink = a linha da chamada insegura.

### 3. Integração

- **`PhpStanRunner`:** gere a config temporária fora do projeto (regras próprias registradas, nível mínimo); rode
  `analyse --error-format=json --no-progress --memory-limit=... -c <config> <projeto>` via `ProcessRunner`, com
  diretório de trabalho fora do projeto. **Nunca** use `phpstan.neon` nem bootstrap do projeto analisado. Faça um teste
  "armadilha" igual ao da tarefa 01.
- **Saída:** ignore todo erro do PHPStan que não venha das suas regras (filtre pelo identificador, ex.: prefixo `tcc.`).
  Os dados do achado (categoria, CWE, severidade, confiança, descrição) podem ir codificados na mensagem em JSON ou no
  identificador. Escolha um formato robusto e documente.
- Crie um mapeador `PhpStanIssueMapper` → `Finding` no padrão da tarefa 01, com descrições em português geradas pelo
  algoritmo e as recomendações pré-definidas da tarefa 01. Se a 01 tiver uma recomendação por categoria, avalie com o
  usuário se a categoria 8 precisa de texto por subgrupo.
- Exponha a saída bruta para `analises.saida_phpstan`.
- O campo `origem` **não** existe nas categorias 7 e 8 (`Category::isTaintFlow()`).

### 4. Testes (PHPUnit, no container)

- **Fixtures positivos e negativos para cada padrão acima,** incluindo: literal resolvido por variável e por constante,
  placeholder, `getenv`, md5 de checksum, `password_hash`, chave por `random_bytes`, IV por `openssl_random_pseudo_bytes`,
  cifra forte (`aes-256-gcm`), cada formato conhecido de segredo e cada formato de arquivo de config.
- **Caso combinado na mesma linha** (`openssl_encrypt('x', 'des-ecb', 'chave', 0, '1234567812345678')`), conforme a
  decisão ❓3.

## Restrições

- Não altere o formato de saída nem as categorias. Não mexa nas categorias 1–6, exceto para integrar o pipeline.
- Aleatoriedade insegura (`rand`, `mt_rand`, `uniqid`) e TLS (`CURLOPT_SSL_VERIFYPEER`) estão **fora do escopo**. Não reporte.
- Código em inglês e PSR-12, comentários e docs em português, distinção clara entre regra própria e ferramenta.
- Não faça commit sem o usuário pedir.

## Critérios de aceite

1. `docker compose exec -T app php bin/analyze tests/Fixtures/smoke` gera **9 achados**: os 6 da tarefa 01, mais
   - `CREDENCIAL_HARDCODED` L9 (literal da senha; confiança `ALTA`, porque ele chega à conexão na L10), e **nenhum**
     achado na L10;
   - `CRIPTO_INSEGURA` L32 (`md5` de senha, severidade `ALTA`);
   - `CRIPTO_INSEGURA` L35 (`des-ecb`, severidade `MEDIA`, CWE-327).
   - **Nenhum** na L53 (`password_hash`) nem na L35 pela chave (vem de `getenv`).
2. A suíte PHPUnit passa inteira, e as duas execuções seguidas geram JSON idêntico.
3. As decisões ❓ estão registradas em `docs/escopo-vulnerabilidades.md`.
4. A interface web mostra os 9 achados e o score correspondente.

## Relatório final

Inclua: o que foi feito, os arquivos, as decisões (com as respostas do usuário), as limitações com exemplos, a saída dos
testes e as perguntas em aberto.
