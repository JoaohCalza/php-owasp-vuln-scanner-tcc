<?php

declare(strict_types=1);

namespace Tcc\Evaluation\Report;

use LogicException;

/**
 * AVALIAÇÃO EXPERIMENTAL (não faz parte do algoritmo de detecção).
 *
 * Uma tabela de resultados com colunas fixas. Cada tabela vira um CSV (cabeçalho em português) e entra no
 * metricas.json. Valores: int, float, string, bool ou null (null = indefinido, ex.: divisão por zero).
 */
final class Table
{
    /** @var list<array<string, int|float|string|bool|null>> */
    private array $rows = [];

    /** @param list<string> $columns */
    public function __construct(
        public readonly string $name,
        public readonly array $columns,
    ) {
    }

    /** @param array<string, int|float|string|bool|null> $row as chaves precisam ser exatamente as colunas, na ordem */
    public function add(array $row): void
    {
        if (array_keys($row) !== $this->columns) {
            throw new LogicException("Linha com colunas diferentes das da tabela $this->name: "
                . implode(', ', array_keys($row)));
        }

        $this->rows[] = $row;
    }

    /** @param list<array<string, int|float|string|bool|null>> $rows */
    public function addAll(array $rows): void
    {
        foreach ($rows as $row) {
            $this->add($row);
        }
    }

    /** @return list<array<string, int|float|string|bool|null>> */
    public function rows(): array
    {
        return $this->rows;
    }
}
