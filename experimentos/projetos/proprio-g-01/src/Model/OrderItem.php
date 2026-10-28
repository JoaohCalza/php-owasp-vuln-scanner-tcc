<?php

declare(strict_types=1);

namespace Loja\Model;

use Loja\Support\Money;

/**
 * Item de um pedido, já com o preço congelado no momento da compra.
 */
final class OrderItem
{
    public int $id;
    public int $orderId;
    public int $productId;
    public string $name;
    public int $quantity;
    public int $unitCents;

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        $i = new self();
        $i->id = (int) ($row['id'] ?? 0);
        $i->orderId = (int) ($row['order_id'] ?? 0);
        $i->productId = (int) ($row['product_id'] ?? 0);
        $i->name = (string) ($row['name'] ?? '');
        $i->quantity = (int) ($row['quantity'] ?? 0);
        $i->unitCents = (int) ($row['unit_cents'] ?? 0);

        return $i;
    }

    public function unitPrice(): Money
    {
        return Money::fromCents($this->unitCents);
    }

    public function lineTotal(): Money
    {
        return $this->unitPrice()->multiply($this->quantity);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'product_id' => $this->productId,
            'name' => $this->name,
            'quantity' => $this->quantity,
            'unit' => $this->unitPrice()->format(),
            'total' => $this->lineTotal()->format(),
        ];
    }
}
