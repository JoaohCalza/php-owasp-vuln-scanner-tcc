<?php

declare(strict_types=1);

namespace Loja\Support;

/**
 * Helpers de array/coleção usados na montagem de catálogo, carrinho e relatórios.
 */
final class Arr
{
    /** @param array<string, mixed> $array */
    public static function get(array $array, string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $array)) {
            return $array[$key];
        }

        $value = $array;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    /** @param array<int, array<string, mixed>> $rows @return array<int|string, array<string, mixed>> */
    public static function keyBy(array $rows, string $key): array
    {
        $result = [];
        foreach ($rows as $row) {
            if (isset($row[$key]) && is_scalar($row[$key])) {
                $result[(string) $row[$key]] = $row;
            }
        }

        return $result;
    }

    /** @param array<int, array<string, mixed>> $rows @return array<int, mixed> */
    public static function pluck(array $rows, string $column): array
    {
        return array_map(static fn (array $row) => $row[$column] ?? null, $rows);
    }

    /** @param array<int, array<string, mixed>> $rows @return array<int|string, array<int, array<string, mixed>>> */
    public static function groupBy(array $rows, string $key): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $bucket = isset($row[$key]) && is_scalar($row[$key]) ? (string) $row[$key] : '';
            $groups[$bucket][] = $row;
        }

        return $groups;
    }

    /** @param array<int, int|float> $values */
    public static function sum(array $values): float
    {
        return array_sum($values);
    }

    /** @param array<int, mixed> $items @return array<int, array<int, mixed>> */
    public static function chunk(array $items, int $size): array
    {
        return $size > 0 ? array_chunk($items, $size) : [$items];
    }
}
