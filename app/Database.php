<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Conexão com o PostgreSQL, usando as variáveis do .env (carregadas pelo docker-compose).
 */
final class Database
{
    public static function connect(): PDO
    {
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            getenv('DB_HOST') ?: 'db',
            getenv('DB_PORT') ?: '5432',
            getenv('DB_NAME') ?: 'tcc',
        );

        return new PDO($dsn, getenv('DB_USER') ?: 'tcc', getenv('DB_PASSWORD') ?: 'tcc', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
}
