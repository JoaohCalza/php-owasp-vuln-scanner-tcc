<?php
/*
 * A whitelist protege em TODAS as categorias de fluxo (1 a 6), não só em 4 a 6 (docs/escopo-vulnerabilidades.md,
 * "Whitelist"): um valor restrito a literais não carrega dado do usuário. Para cada categoria, quatro padrões protegem
 * ("protegido") e dois não (comentário "reportado"): in_array sem true e validação por regex são limitações conhecidas do
 * algoritmo, que reporta o achado mesmo quando o gabarito marca o caso como seguro. Ver expected.json.
 */
$conn = mysqli_connect('localhost', 'app', getenv('DB_PASS'), 'loja');

// ---- 1. SQL Injection
$ordem = $_GET['ordem'];
if (in_array($ordem, ['asc', 'desc'], true)) {
    mysqli_query($conn, "SELECT * FROM produtos ORDER BY id $ordem");                  // protegido: in_array estrito
}
switch ($_GET['campo']) {
    case 'nome':
        $coluna = 'nome';
        break;
    default:
        $coluna = 'id';
}
mysqli_query($conn, "SELECT * FROM produtos ORDER BY $coluna");                        // protegido: switch com literais
$coluna2 = match ($_GET['campo']) {
    'nome' => 'nome',
    default => 'id',
};
mysqli_query($conn, "SELECT * FROM produtos ORDER BY $coluna2");                       // protegido: match com literais
$colunas = ['nome' => 'nome', 'preco' => 'preco'];
mysqli_query($conn, 'SELECT * FROM produtos ORDER BY ' . ($colunas[$_GET['c']] ?? 'id')); // protegido: mapa fixo
if (in_array($ordem, ['asc', 'desc'])) {
    mysqli_query($conn, "SELECT * FROM produtos ORDER BY id $ordem");                  // reportado: in_array sem true
}
if (preg_match('/^[a-z]+$/', $ordem)) {
    mysqli_query($conn, "SELECT * FROM produtos ORDER BY id $ordem");                  // reportado: regex
}

// ---- 2. XSS
$tema = $_GET['tema'];
if (in_array($tema, ['claro', 'escuro'], true)) {
    echo "<body class=\"$tema\">";                                                      // protegido: in_array estrito
}
switch ($_GET['cor']) {
    case 'azul':
        $cor = 'azul';
        break;
    default:
        $cor = 'preto';
}
echo "<p style=\"color: $cor\">";                                                       // protegido: switch com literais
$cor2 = match ($_GET['cor']) {
    'azul' => 'azul',
    default => 'preto',
};
print "<p style=\"color: $cor2\">";                                                     // protegido: match com literais
$cores = ['azul' => '#00f', 'preto' => '#000'];
echo $cores[$_GET['k']] ?? '#000';                                                      // protegido: mapa fixo
if (in_array($tema, ['claro', 'escuro'])) {
    echo "<body class=\"$tema\">";                                                      // reportado: in_array sem true
}
if (preg_match('/^[a-z]+$/', $tema)) {
    echo "<body class=\"$tema\">";                                                      // reportado: regex
}

// ---- 3. Command Injection
$host = $_GET['host'];
if (in_array($host, ['a.com', 'b.com'], true)) {
    system("ping -c 1 $host");                                                          // protegido: in_array estrito
}
switch ($_GET['alvo']) {
    case 'a':
        $alvo = 'a.com';
        break;
    default:
        $alvo = 'b.com';
}
exec("ping -c 1 $alvo");                                                                // protegido: switch com literais
$alvo2 = match ($_GET['alvo']) {
    'a' => 'a.com',
    default => 'b.com',
};
shell_exec("ping -c 1 $alvo2");                                                         // protegido: match com literais
$alvos = ['a' => 'a.com', 'b' => 'b.com'];
passthru('ping -c 1 ' . ($alvos[$_GET['t']] ?? 'a.com'));                               // protegido: mapa fixo
if (in_array($host, ['a.com', 'b.com'])) {
    system("ping -c 1 $host");                                                          // reportado: in_array sem true
}
if (preg_match('/^[a-z.]+$/', $host)) {
    system("ping -c 1 $host");                                                          // reportado: regex
}

// ---- 4. Code Injection
$funcao = $_GET['funcao'];
if (in_array($funcao, ['strtoupper', 'strtolower'], true)) {
    echo call_user_func($funcao, 'x');                                                  // protegido: in_array estrito
}
switch ($_GET['f2']) {
    case 'u':
        $funcao2 = 'strtoupper';
        break;
    default:
        $funcao2 = 'strtolower';
}
echo call_user_func($funcao2, 'x');                                                     // protegido: switch com literais
$funcao3 = match ($_GET['f3']) {
    'u' => 'strtoupper',
    default => 'strtolower',
};
echo $funcao3('x');                                                                     // protegido: match com literais (chamada dinâmica)
$funcoes = ['u' => 'strtoupper', 'l' => 'strtolower'];
echo call_user_func($funcoes[$_GET['f4']] ?? 'strtolower', 'x');                        // protegido: mapa fixo
$expr = $_GET['expr'];
if (in_array($expr, ['1+1', '2+2'], true)) {
    eval('$r = ' . $expr . ';');                                                        // protegido: in_array estrito (eval)
}
if (in_array($funcao, ['strtoupper', 'strtolower'])) {
    echo call_user_func($funcao, 'x');                                                  // reportado: in_array sem true
}
if (preg_match('/^[a-z_]+$/', $funcao)) {
    echo call_user_func($funcao, 'x');                                                  // reportado: regex
}

// ---- 5. File Inclusion
$pagina = $_GET['pagina'];
if (in_array($pagina, ['inicio', 'sobre'], true)) {
    include $pagina . '.php';                                                           // protegido: in_array estrito
}
switch ($_GET['p2']) {
    case 'sobre':
        $arquivo = 'sobre.php';
        break;
    default:
        $arquivo = 'inicio.php';
}
include $arquivo;                                                                       // protegido: switch com literais
$arquivo2 = match ($_GET['p3']) {
    'sobre' => 'sobre.php',
    default => 'inicio.php',
};
require $arquivo2;                                                                      // protegido: match com literais
$paginas = ['inicio' => 'inicio.php', 'sobre' => 'sobre.php'];
include_once $paginas[$_GET['p4']] ?? 'inicio.php';                                     // protegido: mapa fixo
if (in_array($pagina, ['inicio', 'sobre'])) {
    include $pagina . '.php';                                                           // reportado: in_array sem true
}
if (preg_match('/^[a-z]+$/', $pagina)) {
    require_once $pagina . '.php';                                                      // reportado: regex
}

// ---- 6. Path Traversal
$arq = $_GET['arq'];
if (in_array($arq, ['a.txt', 'b.txt'], true)) {
    readfile('dados/' . $arq);                                                          // protegido: in_array estrito
}
switch ($_GET['a2']) {
    case 'a':
        $f = 'a.txt';
        break;
    default:
        $f = 'b.txt';
}
file_get_contents("dados/$f");                                                          // protegido: switch com literais
$f3 = match ($_GET['a3']) {
    'a' => 'a.txt',
    default => 'b.txt',
};
unlink("dados/$f3");                                                                    // protegido: match com literais
$arquivos = ['a' => 'a.txt', 'b' => 'b.txt'];
fopen('dados/' . ($arquivos[$_GET['a4']] ?? 'a.txt'), 'r');                              // protegido: mapa fixo
if (in_array($arq, ['a.txt', 'b.txt'])) {
    readfile('dados/' . $arq);                                                          // reportado: in_array sem true
}
if (preg_match('/^[a-z.]+$/', $arq)) {
    readfile('dados/' . $arq);                                                          // reportado: regex
}
