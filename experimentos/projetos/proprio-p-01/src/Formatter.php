<?php

class Formatter
{
    public function columns(array $rows, string $transform): array
    {
        $out = [];
        foreach ($rows as $row) {
            $out[] = call_user_func($transform, $row['titulo']);
        }
        return $out;
    }

    public function sortBy(array $rows, string $field): array
    {
        $compare = match ($field) {
            'data' => fn(array $a, array $b) => strcmp($a['criado_em'], $b['criado_em']),
            'status' => fn(array $a, array $b) => strcmp($a['status'], $b['status']),
            default => fn(array $a, array $b) => $a['id'] <=> $b['id'],
        };
        usort($rows, $compare);
        return $rows;
    }
}
