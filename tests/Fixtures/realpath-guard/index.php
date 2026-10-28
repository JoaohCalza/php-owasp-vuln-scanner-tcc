<?php
// Path Traversal: "realpath seguido de verificação de prefixo" é sanitizer completo no escopo (regra própria
// RealpathPrefixGuard). Verificação sem realpath, realpath sem verificação e regex continuam reportados.
$base = realpath(__DIR__ . '/uploads');

$caminho = realpath($base . '/' . $_GET['a']);
if ($caminho !== false && str_starts_with($caminho, $base . '/')) {
    readfile($caminho);
}

$outro = realpath($base . '/' . $_GET['b']);
if ($outro === false || !str_starts_with($outro, $base . DIRECTORY_SEPARATOR)) {
    http_response_code(403);
    exit;
}
readfile($outro);

function baixar(string $base): void
{
    $arquivo = realpath($base . '/' . $_GET['c']);
    if (strpos($arquivo, $base) !== 0) {
        return;
    }
    unlink($arquivo);
}

$ultimo = realpath($base . '/' . $_GET['d']);
if (strpos($ultimo, $base) === 0) {
    unlink($ultimo);
}

// Continuam reportados
$semRealpath = $base . '/' . $_GET['e'];
if (str_starts_with($semRealpath, $base)) {
    readfile($semRealpath);
}
$semVerificacao = realpath($base . '/' . $_GET['f']);
readfile($semVerificacao);
$comRegex = realpath($base . '/' . $_GET['g']);
if (preg_match('#^/var/www/uploads/#', $comRegex)) {
    readfile($comRegex);
}
