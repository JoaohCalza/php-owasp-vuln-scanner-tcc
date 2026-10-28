<?php

declare(strict_types=1);

namespace Loja\Repository;

use Loja\Database\Connection;
use Loja\Model\OrderItem;
use PDO;

/**
 * Acesso aos itens de pedido. Gravação e leitura parametrizadas.
 */
final class OrderItemRepository
{
    private PDO $pdo;

    public function __construct(Connection $connection)
    {
        $this->pdo = $connection->pdo();
    }

    /** @return array<int, OrderItem> */
    public function findByOrder(int $orderId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM order_items WHERE order_id = :o ORDER BY id ASC');
        $stmt->execute(['o' => $orderId]);

        return array_map([OrderItem::class, 'fromRow'], $stmt->fetchAll());
    }

    /** @param array<int, array<string, mixed>> $items */
    public function insertMany(int $orderId, array $items): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, name, quantity, unit_cents)
             VALUES (:order_id, :product_id, :name, :quantity, :unit_cents)'
        );

        foreach ($items as $item) {
            $stmt->execute([
                'order_id' => $orderId,
                'product_id' => (int) $item['product_id'],
                'name' => (string) $item['name'],
                'quantity' => (int) $item['quantity'],
                'unit_cents' => (int) $item['unit_cents'],
            ]);
        }
    }

    public function totalUnits(int $orderId): int
    {
        $stmt = $this->pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM order_items WHERE order_id = :o');
        $stmt->execute(['o' => $orderId]);

        return (int) $stmt->fetchColumn();
    }
}
