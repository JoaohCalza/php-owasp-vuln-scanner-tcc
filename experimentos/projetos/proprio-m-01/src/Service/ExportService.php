<?php

namespace Escola\Service;

class ExportService
{
    public function toCsv(array $rows, array $columns, string $transform = ''): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, array_values($columns), ';');

        foreach ($rows as $row) {
            $line = [];
            foreach (array_keys($columns) as $key) {
                $line[] = (string) ($row[$key] ?? '');
            }
            if ($transform !== '') {
                $line = array_map($transform, $line);
            }
            fputcsv($handle, $line, ';');
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);
        return (string) $csv;
    }

    public function sortRows(array $rows, string $order): array
    {
        $comparator = match ($order) {
            'matricula' => fn (array $a, array $b): int => strcmp((string) $a['matricula'], (string) $b['matricula']),
            'nascimento' => fn (array $a, array $b): int => strcmp((string) $a['data_nascimento'], (string) $b['data_nascimento']),
            default => fn (array $a, array $b): int => strcoll((string) $a['nome'], (string) $b['nome']),
        };
        usort($rows, $comparator);
        return $rows;
    }

    public function fileName(string $prefix, string $extension = 'csv'): string
    {
        $prefix = preg_replace('/[^a-z0-9_-]+/', '-', strtolower($prefix));
        return trim($prefix, '-') . '-' . date('Y-m-d') . '.' . $extension;
    }

    public function columnsFor(string $dataset): array
    {
        $map = [
            'alunos' => ['matricula' => 'Matrícula', 'nome' => 'Nome', 'data_nascimento' => 'Nascimento', 'turma_nome' => 'Turma', 'situacao' => 'Situação'],
            'matriculas' => ['matricula' => 'Matrícula', 'aluno' => 'Aluno', 'turma' => 'Turma', 'status' => 'Situação', 'data_matricula' => 'Data'],
        ];
        return $map[$dataset] ?? $map['alunos'];
    }
}
