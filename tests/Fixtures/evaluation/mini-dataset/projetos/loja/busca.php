<?php
require_once __DIR__ . '/inc/layout.php';

$termo = $_GET['q'] ?? '';
cabecalho('Busca');
echo '<p>Resultados para: ' . $termo . '</p>';

$pagina = (int) ($_GET['pagina'] ?? 1);
$total = 40;
$porPagina = 10;
$paginas = (int) ceil($total / $porPagina);

echo '<nav>Página ' . $pagina . ' de ' . $paginas . '</nav>';
echo '<p>Você buscou: ' . htmlspecialchars($termo, ENT_QUOTES, 'UTF-8') . '</p>';
rodape();
