<?php

declare(strict_types=1);

namespace Loja\Model;

use Loja\Support\Money;





final class Cart
{

    private array $items = [];


    public function __construct(array $items = [])
    {
        foreach ($items as $productId => $quantity) {
            $this->items[(int) $productId] = max(0, (int) $quantity);
        }
    }

    public function add(int $productId, int $quantity = 1, int $max = 20): void
    {
        $current = $this->items[$productId] ?? 0;
        $this->items[$productId] = min($max, $current + max(1, $quantity));
    }

    public function setQuantity(int $productId, int $quantity): void
    {
        if ($quantity <= 0) {
            $this->remove($productId);

            return;
        }

        $this->items[$productId] = $quantity;
    }

    public function remove(int $productId): void
    {
        unset($this->items[$productId]);
    }

    public function clear(): void
    {
        $this->items = [];
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }


    public function items(): array
    {
        return $this->items;
    }

    public function totalQuantity(): int
    {
        return array_sum($this->items);
    }






    public function subtotal(array $catalog): Money
    {
        $total = Money::zero();

        foreach ($this->items as $productId => $quantity) {
            if (isset($catalog[$productId])) {
                $total = $total->add($catalog[$productId]->price()->multiply($quantity));
            }
        }

        return $total;
    }


    public function toArray(): array
    {
        return $this->items;
    }
}
