<?php

declare(strict_types=1);

/**
 * Conexão legada em mysqli, mantida apenas para o módulo de relatórios antigo que
 * ainda não foi migrado para a camada PDO. Expõe $legacyLink no escopo global.
 */

$legacyHost = '127.0.0.1';
$legacyUser = 'loja_report';
$legacyPassword = 'R3p0rt!Loja2026';
$legacyDatabase = 'loja';

$legacyLink = mysqli_connect($legacyHost, $legacyUser, $legacyPassword, $legacyDatabase);

if (!$legacyLink) {
    http_response_code(500);
    exit('Falha ao conectar ao banco de relatórios.');
}

mysqli_set_charset($legacyLink, 'utf8mb4');
