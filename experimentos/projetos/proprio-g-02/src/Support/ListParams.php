<?php

declare(strict_types=1);

namespace Clinica\Support;

final class ListParams
{
    public const DEFAULT_LIMIT = 25;

    public const MAX_LIMIT = 200;

    public static function sortColumn(string $raw, string $fallback): string
    {
        $column = strtolower(trim($raw));

        return $column === '' ? $fallback : str_replace(' ', '_', $column);
    }

    public static function direction(string $raw): string
    {
        return strtolower($raw) === 'desc' ? 'DESC' : 'ASC';
    }

    public static function limit(int $raw): int
    {
        if ($raw <= 0) {
            return self::DEFAULT_LIMIT;
        }

        return min($raw, self::MAX_LIMIT);
    }

    public static function offset(int $page, int $limit): int
    {
        return max(0, ($page - 1) * $limit);
    }

    public static function meta(int $total, int $page, int $limit): array
    {
        return [
            'total' => $total,
            'pagina' => $page,
            'por_pagina' => $limit,
            'paginas' => (int) ceil($total / max(1, $limit)),
        ];
    }
}
