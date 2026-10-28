<?php
// Fluxos que o Psalm reporta mas que ficam FORA do escopo: nenhum achado esperado (expected.json vazio).
$x = $_GET['x'];
header('Location: ' . $x);
setcookie('preferencia', $x);
unserialize($x);
$curl = curl_init($x);
sleep($x);
symlink($x, '/tmp/atalho');
$objeto = new $x();
$reflexao = new ReflectionClass($x);
$pdo = new PDO('sqlite::memory:');
$resultado = $pdo->query('SELECT 1');
$resultado->fetchObject($x);
error_log(print_r($_POST, true));
$texto = var_export($x, true);
extract($_GET);
