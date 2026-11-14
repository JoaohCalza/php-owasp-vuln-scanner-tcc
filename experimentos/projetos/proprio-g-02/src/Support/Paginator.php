<?php

declare(strict_types=1);

namespace Clinica\Support;

final class Paginator
{
    private int $total;

    private int $page;

    private int $perPage;

    public function __construct(int $total, int $page, int $perPage)
    {
        $this->total = max(0, $total);
        $this->perPage = max(1, $perPage);
        $this->page = min(max(1, $page), $this->lastPage());
    }

    public function page(): int
    {
        return $this->page;
    }

    public function perPage(): int
    {
        return $this->perPage;
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function lastPage(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    public function hasPrevious(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->lastPage();
    }

    public function window(int $size = 5): array
    {
        $half = intdiv($size, 2);
        $start = max(1, $this->page - $half);
        $end = min($this->lastPage(), $start + $size - 1);
        $start = max(1, $end - $size + 1);

        return range($start, $end);
    }

    public function summary(): string
    {
        if ($this->total === 0) {
            return 'Nenhum registro encontrado';
        }

        $first = $this->offset() + 1;
        $last = min($this->total, $this->offset() + $this->perPage);

        return sprintf('Exibindo %d a %d de %d registros', $first, $last, $this->total);
    }
}
