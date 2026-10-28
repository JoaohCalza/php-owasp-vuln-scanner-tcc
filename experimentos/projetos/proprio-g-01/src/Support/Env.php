<?php

declare(strict_types=1);

namespace Loja\Support;

/**
 * Leitura tipada de variáveis de ambiente, com valores padrão. Centraliza o acesso ao
 * getenv() para o restante da aplicação.
 */
final class Env
{
    public static function get(string $key, ?string $default = null): ?string
    {
        $value = getenv($key);

        return $value === false ? $default : $value;
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = getenv($key);

        return $value === false ? $default : (int) $value;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = getenv($key);

        if ($value === false) {
            return $default;
        }

        return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
    }

    public static function required(string $key): string
    {
        $value = getenv($key);

        if ($value === false || $value === '') {
            throw new \RuntimeException("Variável de ambiente ausente: {$key}");
        }

        return $value;
    }
}
