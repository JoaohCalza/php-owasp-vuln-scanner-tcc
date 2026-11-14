<?php

return [
    'driver' => 'mysql',
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => (int) (getenv('DB_PORT') ?: 3306),
    'database' => getenv('DB_NAME') ?: 'clinica',
    'username' => getenv('DB_USER') ?: 'clinica_app',
    'password' => getenv('DB_PASSWORD'),
    'charset' => 'utf8mb4',
    'options' => [
        'persistent' => false,
        'timeout' => 5,
    ],
];
