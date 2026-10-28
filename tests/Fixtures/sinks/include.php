<?php
// 5. File Inclusion: cada sink do escopo (positivo) e a whitelist (negativo). Ver expected.json.
$pagina = $_GET['pagina'];
include $pagina;
include_once "paginas/$pagina.php";
require $pagina . '.php';
require_once __DIR__ . '/' . $pagina;

// Negativos: mapa fixo e switch com literais
$mapa = ['inicio' => 'inicio.php', 'sobre' => 'sobre.php'];
include $mapa[$pagina] ?? 'inicio.php';
switch ($pagina) {
    case 'sobre':
        $arquivo = 'sobre.php';
        break;
    default:
        $arquivo = 'inicio.php';
}
include $arquivo;
