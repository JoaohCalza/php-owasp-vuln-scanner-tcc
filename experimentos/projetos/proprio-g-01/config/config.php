<?php

declare(strict_types=1);

/**
 * Configuração geral da loja. Carregada por includes/bootstrap.php e disponível
 * via helper config(). Os valores de ambiente (banco, e-mail) vêm do arquivo .env.
 */

return [
    'app' => [
        'name' => 'Loja Modelo',
        'env' => 'production',
        'url' => 'http://localhost:8000',
        'locale' => 'pt_BR',
        'timezone' => 'America/Sao_Paulo',
        'items_per_page' => 12,
    ],

    'catalog' => [
        'default_sort' => 'relevancia',
        'allowed_sort' => ['relevancia', 'menor_preco', 'maior_preco', 'novidades', 'nome'],
        'min_search_length' => 2,
        'featured_limit' => 8,
    ],

    'cart' => [
        'max_quantity' => 20,
        'session_key' => 'loja_cart',
    ],

    'payment' => [
        'provider' => 'gateway-exemplo',
        'currency' => 'BRL',
        'installments_max' => 12,
        'public_key' => 'pub_9f1c2d3e4a5b6c7d8e9f0a1b',
        'secret_key' => 'sk_live_7Hb2Kd9Lp0Qr4Tx8Zc3Vn6M',
        'webhook_path' => '/public/webhook.php',
    ],

    'mail' => [
        'from_name' => 'Loja Modelo',
        'templates_dir' => 'templates/mail',
    ],

    'cache' => [
        'enabled' => true,
        'ttl' => 3600,
        'dir' => 'storage/cache',
    ],
];
