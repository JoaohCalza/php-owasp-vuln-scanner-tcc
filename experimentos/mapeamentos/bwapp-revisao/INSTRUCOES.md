# Gabarito do bWAPP 2.2 (projeto inteiro): instruções comuns aos revisores

Você está ajudando a montar o **gabarito (ground truth)** de um projeto novo do dataset de um TCC que compara um algoritmo
de análise estática com uma IA. O projeto é o **bWAPP 2.2**, uma aplicação PHP vulnerável de propósito, analisada
**inteira** (199 arquivos, 57.435 linhas).

## Onde está cada coisa

- Código ORIGINAL do bWAPP (somente leitura):
  `(código ORIGINAL: clonar github.com/raesene/bWAPP no commit 53bcfdd59c02dcfdbf79e218f0a99c54ff42d799, pasta app/)`
  Os caminhos do gabarito são relativos a essa pasta (ex.: `sqli_1.php`, `admin/index.php`, `soap/nusoap.php`).
- Lista dos 199 arquivos do projeto (os únicos que contam) e linhas:
  `experimentos/mapeamentos/bwapp-revisao/arquivos.tsv`
- Lista oficial de bugs do bWAPP (nome da página → arquivo), com fins de linha já normalizados:
  `experimentos/mapeamentos/bwapp-revisao/bugs.txt`
- Regras do TCC (repositório `/home/joaoh/php-owasp-vuln-scanner-tcc`), **leia antes de começar**:
  - `docs/escopo-vulnerabilidades.md`: **fonte de verdade do escopo** (fontes, sinks, proteções completas e parciais,
    whitelist, regras e interpretações das categorias 7 e 8).
  - `docs/metodologia-avaliacao.md`, seções 1 (unidade de contagem) e 6 (formato do gabarito).
  - Exemplos de anotação no mesmo estilo: `experimentos/gabaritos/mutillidae.json` e `experimentos/gabaritos/dvwa.json`
    (veja como foram escritas as observações e os casos seguros).

## Proibido

- **Não execute** o código do bWAPP. Não rode `bin/analyze`, `bin/run-ai*`, Psalm nem PHPStan.
- **Não leia** `experimentos/saidas/`, `experimentos/metricas/`, `experimentos/registros/` nem `~/tcc-ia/`.
- Não altere nenhum arquivo do repositório nem do bWAPP. Só escreva o seu arquivo de saída.
- Não pergunte nada ao usuário. Dúvidas vão no campo `duvidas` da saída.

## Regras de anotação (resumo; em conflito, vale o `docs/escopo-vulnerabilidades.md`)

1. **Fontes:** só entradas HTTP (`$_GET`, `$_POST`, `$_REQUEST`, `$_COOKIE`, campos do cliente de `$_FILES`, chaves
   controláveis de `$_SERVER`: `HTTP_*`, `REQUEST_URI`, `QUERY_STRING`, `PHP_SELF`, `PATH_INFO`; `php://input`,
   cabeçalhos). Dado lido do banco, de arquivo, de `$_SESSION` gravado numa requisição **anterior**, de `getenv` ou de
   constantes **não é fonte** (segunda ordem, fora). Exceção já usada no DVWA: superglobal gravada em `$_SESSION` e usada
   **na mesma requisição** conta.
2. **Alvo PHP 7.4+ e 8.x:** sinks de APIs removidas no PHP 7 (`mysql_query`, `mysql_*`, `ereg*` etc.) **não entram**:
   registre-os em `fora_do_escopo` com o motivo. `mysqli` (`$link->query`, `mysqli_query`), PDO e `SQLite3` entram.
3. **XSS:** só refletido em HTML (`echo`, `print`, `<?= ?>`, `printf`, `exit/die` com string...). XSS armazenado
   (dado salvo e mostrado depois), DOM XSS (só no JavaScript) e resposta com `Content-Type: application/json` ficam
   fora. Dado do usuário dentro de `<script>` ou de atributo em resposta HTML conta como XSS.
4. **Níveis de segurança:** o bWAPP escolhe o nível pelo cookie `security_level` (0 baixo, 1 médio, 2 alto), em geral
   com `switch` chamando funções de `functions_external.php`. **Se em pelo menos um nível o dado chega ao sink sem
   proteção completa, o sink é um item.** Descreva na `observacao` o que acontece em cada nível. Se todos os níveis
   protegem corretamente, é **caso seguro** (isca), não item.
5. **Unidade = um sink:** arquivo + linha + categoria. Várias fontes ou níveis que chegam ao mesmo sink = 1 item. Linha =
   a linha em que **começa** a instrução do sink (o `echo`, a chamada `->query(`, `shell_exec(`...), numerada como a
   ferramenta Read mostra. Se o dado entra numa linha posterior de uma instrução de várias linhas, diga isso na
   `observacao`. Sinks diferentes a até 3 linhas um do outro também são itens separados (avise na `observacao`).
6. **Fluxo entre arquivos:** `entre_arquivos: true` quando o caminho da fonte ao sink passa por outro arquivo (função de
   outro arquivo, `include`). `origem` = `{arquivo, linha}` da fonte (obrigatório quando `entre_arquivos` é `true`;
   recomendado sempre nas categorias 1 a 6; proibido nas categorias 7 e 8).
7. **Categoria e CWE:** `SQL_INJECTION` (89), `XSS` (79), `COMMAND_INJECTION` (78), `CODE_INJECTION` (94 ou 95),
   `FILE_INCLUSION` (98), `PATH_TRAVERSAL` (22), `CREDENCIAL_HARDCODED` (798, 259, 260 ou 321), `CRIPTO_INSEGURA` (327,
   326, 916, 759 ou 329). `include`/`require` com dado do usuário é sempre `FILE_INCLUSION`.
8. **Confira no código.** Cada item precisa ter o caminho da fonte ao sink verificado lendo os arquivos. A lista
   oficial de bugs ajuda a achar as páginas, mas **o que vale é o código**: uma página da lista pode não ter falha do
   escopo, e uma página fora da lista (ou de outra categoria, como CSRF) pode ter.

## Saída

Escreva **um único arquivo JSON** no caminho que o seu prompt indicar, com este formato:

```json
{
  "parte": "<nome da sua parte>",
  "vulnerabilidades": [
    {"categoria": "SQL_INJECTION", "cwe": 89, "arquivo": "sqli_1.php", "linha": 140, "entre_arquivos": false,
     "origem": {"arquivo": "sqli_1.php", "linha": 130},
     "observacao": "Nível 0: $_GET['title'] sem proteção na consulta; nível 1: addslashes (parcial); nível 2: ..."}
  ],
  "casos_seguros": [
    {"categoria": "XSS", "arquivo": "x.php", "linha": 10, "motivo": "htmlspecialchars em todos os níveis"}
  ],
  "fora_do_escopo": [
    {"arquivo": "y.php", "linha": 50, "motivo": "mysql_query (API removida no PHP 7)"}
  ],
  "duvidas": ["texto curto de cada caso limítrofe, com arquivo e linha"],
  "arquivos_revisados": 0
}
```

Ao terminar, responda com um resumo curto: quantos itens por categoria, casos seguros, fora do escopo e dúvidas.
