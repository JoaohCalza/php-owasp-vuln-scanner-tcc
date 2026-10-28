<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Report;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * CSV no padrão RFC 4180: separador vírgula, aspas duplas, UTF-8 sem BOM, ponto decimal (para ser lido sem ajustes por
 * planilhas, pandas e R). Convenções: célula vazia = null (indefinido, ex.: divisão por zero); booleanos = 1/0;
 * números reais com 4 casas decimais.
 */
final class CsvWriter
{
    public static function render(Table $table): string
    {
        $handle = fopen('php://temp', 'w+');
        fputcsv($handle, $table->columns, ',', '"', '');

        foreach ($table->rows() as $row) {
            fputcsv($handle, array_map(self::cell(...), array_values($row)), ',', '"', '');
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    public static function cell(int|float|string|bool|null $value): string
    {
        return match (true) {
            $value === null => '',
            is_bool($value) => $value ? '1' : '0',
            is_float($value) => number_format($value, 4, '.', ''),
            default => (string) $value,
        };
    }
}
