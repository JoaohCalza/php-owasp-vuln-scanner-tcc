<?php

declare(strict_types=1);

session_start();

$config = require __DIR__ . '/../config/app.php';

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/layout.php';

spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/../src/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

$database = new Database(
    getenv('DB_DSN') ?: 'mysql:host=localhost;dbname=chamados;charset=utf8mb4',
    getenv('DB_USER') ?: 'chamados',
    getenv('DB_PASSWORD') ?: ''
);
