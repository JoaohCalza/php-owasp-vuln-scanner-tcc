<?php

return [
    'backup' => [
        'driver' => 's3',
        'region' => 'sa-east-1',
        'bucket' => 'vidaplena-backups',
        'prefix' => 'prontuarios/',
        'access_key_id' => 'AKIAQ7ZK3M5RT2WX9PLN',
        'secret_access_key' => getenv('S3_SECRET_ACCESS_KEY'),
        'retention_days' => 180,
    ],
    'documents' => [
        'max_size_mb' => 25,
        'allowed_extensions' => ['pdf', 'jpg', 'jpeg', 'png', 'dcm'],
    ],
];
