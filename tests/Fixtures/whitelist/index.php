<?php
// Whitelist (escopo): in_array estrito com array literal, switch/match com literais e mapa fixo neutralizam o
// achado. in_array sem true e validação por regex NÃO contam como whitelist. Ver expected.json.
$pagina = $_GET['pagina'];
if (in_array($pagina, ['inicio', 'sobre'], true)) {
    include $pagina . '.php';
}
if (in_array($pagina, ['inicio', 'sobre'])) {
    include $pagina . '.php';
}
switch ($pagina) {
    case 'sobre':
        $arquivo = 'sobre.php';
        break;
    default:
        $arquivo = 'inicio.php';
}
include $arquivo;
$destino = match ($pagina) {
    'sobre' => 'sobre.php',
    default => 'inicio.php',
};
include $destino;
$paginas = ['inicio' => 'inicio.php', 'sobre' => 'sobre.php'];
include $paginas[$_GET['p']] ?? 'inicio.php';
if (preg_match('/^[a-z]+$/', $pagina)) {
    include $pagina . '.php';
}

// Code Injection e Path Traversal com whitelist
$acao = $_GET['acao'];
if (in_array($acao, ['strtoupper', 'strtolower'], true)) {
    echo call_user_func($acao, 'texto');
}
$relatorio = $_GET['relatorio'];
if (in_array($relatorio, ['vendas.csv', 'estoque.csv'], true)) {
    readfile('relatorios/' . $relatorio);
}
if (in_array($relatorio, ['vendas.csv', 'estoque.csv'])) {
    readfile('relatorios/' . $relatorio);
}
