<?php
require_once __DIR__ . '/inc/db.php';
require_once __DIR__ . '/inc/layout.php';

$id = $_GET['id'] ?? '';
$produto = buscar_produto($conexao, $id);

cabecalho('Loja');
echo '<h1>' . htmlspecialchars($produto['nome'] ?? '', ENT_QUOTES, 'UTF-8') . '</h1>';
rodape();
