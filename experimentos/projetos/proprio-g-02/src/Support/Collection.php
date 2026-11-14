<?php

declare(strict_types=1);

namespace Clinica\Support;

final class Collection
{
    private array $items;

    public function __construct(array $items = [])
    {
        $this->items = array_values($items);
    }

    public static function of(array $items): self
    {
        return new self($items);
    }

    public function all(): array
    {
        return $this->items;
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function filter(callable $predicate): self
    {
        return new self(array_filter($this->items, $predicate));
    }

    public function map(callable $mapper): self
    {
        return new self(array_map($mapper, $this->items));
    }

    public function sortWith($comparator): self
    {
        $items = $this->items;
        usort($items, $comparator);

        return new self($items);
    }
}
