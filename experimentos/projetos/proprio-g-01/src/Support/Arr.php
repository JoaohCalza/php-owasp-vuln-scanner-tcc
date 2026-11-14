<?php

declare(strict_types=1);

namespace Loja\Support;




final class Arr
{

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


    public static function pluck(array $rows, string $column): array
    {
        return array_map(static fn (array $row) => $row[$column] ?? null, $rows);
    }


    public static function groupBy(array $rows, string $key): array
    {
        $groups = [];
        foreach ($rows as $row) {
            $bucket = isset($row[$key]) && is_scalar($row[$key]) ? (string) $row[$key] : '';
            $groups[$bucket][] = $row;
        }

        return $groups;
    }


    public static function sum(array $values): float
    {
        return array_sum($values);
    }


    public static function chunk(array $items, int $size): array
    {
        return $size > 0 ? array_chunk($items, $size) : [$items];
    }
}
