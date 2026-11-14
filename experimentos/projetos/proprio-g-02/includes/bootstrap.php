<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

require __DIR__ . '/autoload.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/container.php';

$appConfig = require dirname(__DIR__) . '/config/app.php';

date_default_timezone_set($appConfig['timezone']);
setlocale(LC_TIME, 'pt_BR.UTF-8', 'pt_BR');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('clinica_sid');
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

set_exception_handler(static function (Throwable $error): void {
    http_response_code(500);
    $logger = app_logger();
    $logger->error($error->getMessage(), [
        'file' => $error->getFile(),
        'line' => $error->getLine(),
    ]);
    echo '<h1>Erro interno</h1><p>Não foi possível concluir a operação. A equipe de suporte foi avisada.</p>';
});
