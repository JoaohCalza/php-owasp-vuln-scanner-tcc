<?php

declare(strict_types=1);

namespace Clinica\Support;

final class Csv
{
    public static function build(array $header, array $rows, string $separator = ';'): string
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, $header, $separator);

        foreach ($rows as $row) {
            $line = [];
            foreach (array_keys($header) as $key) {
                $line[] = self::neutralize((string) ($row[$key] ?? ''));
            }
            fputcsv($stream, $line, $separator);
        }

        rewind($stream);
        $content = (string) stream_get_contents($stream);
        fclose($stream);

        return $content;
    }

    private static function neutralize(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
