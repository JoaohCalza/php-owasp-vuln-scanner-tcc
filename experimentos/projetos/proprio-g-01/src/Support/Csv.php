<?php

declare(strict_types=1);

namespace Loja\Support;





final class Csv
{




    public static function fromRows(array $rows, array $columns, string $delimiter = ';'): string
    {
        $lines = [self::line($columns, $delimiter)];

        foreach ($rows as $row) {
            $ordered = [];
            foreach ($columns as $column) {
                $ordered[] = (string) ($row[$column] ?? '');
            }
            $lines[] = self::line($ordered, $delimiter);
        }

        return implode("\r\n", $lines) . "\r\n";
    }


    private static function line(array $values, string $delimiter): string
    {
        return implode($delimiter, array_map([self::class, 'escape'], $values));
    }

    private static function escape(string $value): string
    {
        if (preg_match('/["\r\n;,]/', $value)) {
            return '"' . str_replace('"', '""', $value) . '"';
        }

        return $value;
    }
}
