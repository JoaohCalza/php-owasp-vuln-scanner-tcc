<?php

declare(strict_types=1);

namespace Loja\Support;

/**
 * Paginador com janela deslizante de páginas, usado nas listagens do catálogo e do painel.
 */
final class Pagination
{
    private int $total;
    private int $perPage;
    private int $current;

    public function __construct(int $total, int $perPage, int $current)
    {
        $this->total = max(0, $total);
        $this->perPage = max(1, $perPage);
        $this->current = max(1, $current);
    }

    public function pages(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    public function current(): int
    {
        return min($this->current, $this->pages());
    }

    public function offset(): int
    {
        return ($this->current() - 1) * $this->perPage;
    }

    public function hasPrevious(): bool
    {
        return $this->current() > 1;
    }

    public function hasNext(): bool
    {
        return $this->current() < $this->pages();
    }

    /**
     * Devolve a janela de páginas visível ao redor da página atual.
     *
     * @return array<int, int>
     */
    public function window(int $size = 5): array
    {
        $pages = $this->pages();
        $half = (int) floor($size / 2);
        $start = max(1, $this->current() - $half);
        $end = min($pages, $start + $size - 1);
        $start = max(1, $end - $size + 1);

        return range($start, $end);
    }

    /** @return array<string, int> */
    public function toArray(): array
    {
        return [
            'total' => $this->total,
            'per_page' => $this->perPage,
            'current' => $this->current(),
            'pages' => $this->pages(),
        ];
    }
}
