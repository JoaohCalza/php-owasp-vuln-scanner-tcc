<?php

declare(strict_types=1);

date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$config = require __DIR__ . '/../config/app.php';

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/flash.php';
require_once __DIR__ . '/layout.php';

spl_autoload_register(function (string $class): void {
    $prefix = 'Escola\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = __DIR__ . '/../src/' . $relative . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

$database = new Escola\Support\Database(
    getenv('DB_DSN') ?: 'mysql:host=localhost;dbname=escola;charset=utf8mb4',
    getenv('DB_USER') ?: 'escola_app',
    getenv('DB_PASSWORD') ?: ''
);

$currentUser = $_SESSION['usuario'] ?? null;
