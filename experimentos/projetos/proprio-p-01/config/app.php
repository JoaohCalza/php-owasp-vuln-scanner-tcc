<?php

return [
    'nome' => 'Central de Chamados',
    'itens_por_pagina' => 15,
    'anexos_dir' => __DIR__ . '/../storage/anexos',
    'smtp' => [
        'host' => 'smtp.empresa.local',
        'porta' => 587,
        'usuario' => 'chamados@empresa.local',
        'smtp_password' => 'Rv8#kQ2!mZt4',
    ],
    'remetente' => 'chamados@empresa.local',
];
