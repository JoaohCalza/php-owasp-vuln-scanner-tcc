<?php

declare(strict_types=1);

namespace Loja\Service;

use Loja\Database\QueryRunner;





final class InventoryService
{
    public const IN = 'entrada';
    public const OUT = 'saida';
    public const ADJUST = 'ajuste';

    private QueryRunner $runner;

    public function __construct(QueryRunner $runner)
    {
        $this->runner = $runner;
    }




    public function move(int $productId, string $type, int $quantity, string $note = ''): void
    {
        $delta = match ($type) {
            self::IN, self::ADJUST => abs($quantity),
            self::OUT => -abs($quantity),
            default => 0,
        };

        $this->runner->execute(
            'INSERT INTO stock_movements (product_id, type, quantity, note, created_at)
             VALUES (:product_id, :type, :quantity, :note, NOW())',
            ['product_id' => $productId, 'type' => $type, 'quantity' => $quantity, 'note' => $note]
        );

        $this->runner->execute(
            'UPDATE products SET stock = GREATEST(0, stock + :delta) WHERE id = :id',
            ['delta' => $delta, 'id' => $productId]
        );
    }

    public function currentStock(int $productId): int
    {
        return (int) $this->runner->scalar(
            'SELECT stock FROM products WHERE id = :id',
            ['id' => $productId]
        );
    }




    public function lowStock(int $threshold = 5): array
    {
        return $this->runner->select(
            'SELECT id, sku, name, stock FROM products WHERE active = 1 AND stock <= :t ORDER BY stock ASC',
            ['t' => $threshold]
        );
    }




    public function history(int $productId, int $limit = 50): array
    {
        return $this->runner->select(
            'SELECT * FROM stock_movements WHERE product_id = :id ORDER BY created_at DESC LIMIT :limit',
            ['id' => $productId, 'limit' => $limit]
        );
    }
}
