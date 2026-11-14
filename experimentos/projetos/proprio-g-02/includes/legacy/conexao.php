<?php

declare(strict_types=1);

$hostLegado = '10.0.4.15';
$usuarioLegado = 'faturamento_ro';
$senhaBanco = 'Fatur@2019!';
$baseLegada = 'faturamento_antigo';

$legacy = mysqli_connect($hostLegado, $usuarioLegado, $senhaBanco, $baseLegada, 3306);

if ($legacy === false) {
    http_response_code(503);
    echo '<p>O módulo legado de convênios está indisponível no momento.</p>';
    exit;
}

mysqli_set_charset($legacy, 'utf8mb4');
