<?php

return [
    'name' => 'Clínica Vida Plena',
    'timezone' => 'America/Sao_Paulo',
    'locale' => 'pt_BR',
    'per_page' => 20,
    'schedule' => [
        'slot_minutes' => 20,
        'opening' => '07:00',
        'closing' => '19:00',
        'weekdays' => [1, 2, 3, 4, 5, 6],
        'max_overbooking' => 2,
    ],
    'billing' => [
        'tiss_version' => '4.01.00',
        'default_due_days' => 30,
        'gloss_tolerance' => 0.05,
    ],
    'lab' => [
        'base_url' => getenv('LAB_BASE_URL') ?: 'https://api.labcentral.local/v2',
        'client_id' => getenv('LAB_CLIENT_ID') ?: 'vidaplena-01',
        'client_token' => getenv('LAB_CLIENT_TOKEN') ?: '',
        'timeout' => 15,
    ],
    'mail' => [
        'host' => getenv('MAIL_HOST') ?: 'localhost',
        'port' => 587,
        'user' => getenv('MAIL_USER') ?: '',
        'password' => getenv('MAIL_PASSWORD') ?: '',
        'from' => 'agenda@vidaplena.local',
    ],
    'paths' => [
        'storage' => '/var/clinica/storage',
        'documents' => '/var/clinica/storage/documentos',
        'attachments' => '/var/clinica/storage/anexos',
        'lab_inbox' => '/var/clinica/storage/laboratorio',
        'exports' => '/var/clinica/exports',
        'thumbs' => '/var/clinica/storage/miniaturas',
        'invoices' => '/var/clinica/storage/guias',
        'cache' => '/var/clinica/cache',
        'logs' => '/var/clinica/logs',
    ],
];
