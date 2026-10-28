<?php
require __DIR__ . '/lib/bootstrap.php';

$nome = $_GET['arquivo'] ?? '';
header('Content-Type: application/octet-stream');
echo ler_documento($nome);
