<?php
// O uso da constante noutro arquivo não gera achado nesta linha: o segredo é um só, e está em config.php.
$pdo = new PDO($dsn, 'app', DB_PASS);            // -
$pdo2 = new PDO($dsn, 'app', GENERIC);           // -
