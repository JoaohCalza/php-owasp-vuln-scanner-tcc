<?php

declare(strict_types=1);

namespace Loja\Repository;

use Loja\Database\Connection;
use Loja\Model\Order;
use PDO;

/**
 * Acesso aos pedidos. A listagem administrativa aceita filtros montados pela camada
 * de serviço; a gravação usa consultas parametrizadas.
 */
final class OrderRepository
{
    private PDO $pdo;

    public function __construct(Connection $connection)
    {
        $this->pdo = $connection->pdo();
    }

    /**
     * Pesquisa pedidos aplicando um trecho de WHERE já montado pelo serviço de pedidos.
     *
     * @return array<int, Order>
     */
    public function search(string $whereClause, string $orderColumn): array
    {
        $sql = 'SELECT * FROM orders';

        if ($whereClause !== '') {
            $sql .= ' WHERE ' . $whereClause;
        }

        $sql .= ' ORDER BY ' . $orderColumn . ' DESC LIMIT 200';

        $stmt = $this->pdo->query($sql);

        return array_map([Order::class, 'fromRow'], $stmt->fetchAll());
    }

    public function findById(int $id): ?Order
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? Order::fromRow($row) : null;
    }

    /** @return array<int, Order> */
    public function findByCustomer(int $customerId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE customer_id = :c ORDER BY created_at DESC');
        $stmt->execute(['c' => $customerId]);

        return array_map([Order::class, 'fromRow'], $stmt->fetchAll());
    }

    public function updateStatus(int $orderId, string $status): void
    {
        $stmt = $this->pdo->prepare('UPDATE orders SET status = :s WHERE id = :id');
        $stmt->execute(['s' => $status, 'id' => $orderId]);
    }

    /** @param array<string, mixed> $data */
    public function insert(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO orders (customer_id, status, subtotal_cents, shipping_cents, reference, created_at)
             VALUES (:customer_id, :status, :subtotal_cents, :shipping_cents, :reference, NOW())'
        );
        $stmt->execute($data);

        return (int) $this->pdo->lastInsertId();
    }
}
