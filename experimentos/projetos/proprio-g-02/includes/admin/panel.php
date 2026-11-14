<?php

declare(strict_types=1);

$dadosPainel = [
    'usuariosAtivos' => $usuariosAtivos ?? [],
    'filaPendente' => $filaPendente ?? [],
    'indicadores' => $indicadores ?? [],
];

extract($dadosPainel, EXTR_SKIP);

include dirname(__DIR__, 2) . '/templates/admin/' . $painel . '.php';
