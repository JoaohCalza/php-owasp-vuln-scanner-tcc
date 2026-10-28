<?php

declare(strict_types=1);

/**
 * Autoloader PSR-4 para o namespace Loja\ mapeado em src/. Evita a dependência de
 * um autoloader externo neste projeto de demonstração.
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'Loja\\';
    $baseDir = dirname(__DIR__) . '/src/';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require $file;
    }
});
