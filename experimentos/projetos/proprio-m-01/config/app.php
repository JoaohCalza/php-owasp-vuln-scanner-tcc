<?php

return [
    'nome' => 'Escola Municipal Monteiro Lobato',
    'sigla' => 'EMML',
    'ano_letivo' => 2026,
    'itens_por_pagina' => 20,
    'media_aprovacao' => 6.0,
    'media_recuperacao' => 4.0,
    'frequencia_minima' => 75,
    'bimestres' => 4,
    'turnos' => [
        'manha' => 'Manhã',
        'tarde' => 'Tarde',
        'noite' => 'Noite',
    ],
    'caminhos' => [
        'documentos' => __DIR__ . '/../storage/documentos',
        'matriculas' => __DIR__ . '/../storage/matriculas',
        'backups' => __DIR__ . '/../storage/backups',
        'boletins' => __DIR__ . '/../storage/boletins',
        'temp' => __DIR__ . '/../storage/tmp',
        'dados' => __DIR__ . '/../storage/dados',
    ],
    'smtp' => [
        'host' => 'smtp.escola.local',
        'porta' => 587,
        'usuario' => 'secretaria@escola.local',
        'senha' => 'changeme',
    ],
    'legado' => [
        'host' => 'diario.escola.local',
        'usuario' => 'diario',
        'base' => 'diario_classe',
    ],
    'pdf' => [
        'binario' => '/usr/local/bin/wkhtmltopdf',
        'margem' => '12mm',
    ],
];
