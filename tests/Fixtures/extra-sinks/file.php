<?php
// Decisão 2 de 27/10/2026: sinks nativos do Psalm incorporados ao escopo (Path Traversal).
$arquivo = $_GET['arquivo'];
parse_ini_file($arquivo);
chown($arquivo, 'www-data');
lchown($arquivo, 'www-data');
tempnam($arquivo, 'tcc');
php_strip_whitespace($arquivo);

// Negativos: basename é sanitizer completo de Path Traversal
parse_ini_file('config/' . basename($arquivo));
chown('uploads/' . basename($arquivo), 'www-data');
php_strip_whitespace('modelos/' . basename($arquivo));
