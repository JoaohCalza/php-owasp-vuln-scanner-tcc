<?php

declare(strict_types=1);

namespace Loja\Model;

/**
 * Registro de uma movimentação de estoque (entrada, saída ou ajuste).
 */
final class StockMovement
{
    public int $id;
    public int $productId;
    public string $type;
    public int $quantity;
    public string $note;
    public string $createdAt;

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        $m = new self();
        $m->id = (int) ($row['id'] ?? 0);
        $m->productId = (int) ($row['product_id'] ?? 0);
        $m->type = (string) ($row['type'] ?? 'ajuste');
        $m->quantity = (int) ($row['quantity'] ?? 0);
        $m->note = (string) ($row['note'] ?? '');
        $m->createdAt = (string) ($row['created_at'] ?? '');

        return $m;
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'entrada' => 'Entrada',
            'saida' => 'Saída',
            default => 'Ajuste',
        };
    }

    public function signedQuantity(): int
    {
        return $this->type === 'saida' ? -abs($this->quantity) : abs($this->quantity);
    }
}
