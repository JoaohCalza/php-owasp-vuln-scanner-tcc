<?php

declare(strict_types=1);

namespace Loja\Repository;

use Loja\Database\Connection;
use PDO;

/**
 * Acesso às solicitações de troca e devolução. Todas as consultas são parametrizadas.
 */
final class ReturnRepository
{
    private PDO $pdo;

    public function __construct(Connection $connection)
    {
        $this->pdo = $connection->pdo();
    }

    /** @param array<string, mixed> $data */
    public function insert(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO returns (order_id, customer_id, reason, kind, status, created_at)
             VALUES (:order_id, :customer_id, :reason, :kind, :status, NOW())'
        );
        $stmt->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    /** @return array<int, array<string, mixed>> */
    public function byCustomer(int $customerId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM returns WHERE customer_id = :c ORDER BY created_at DESC');
        $stmt->execute(['c' => $customerId]);

        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function pending(): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM returns WHERE status = 'aberta' ORDER BY created_at ASC");
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function updateStatus(int $returnId, string $status): void
    {
        $stmt = $this->pdo->prepare('UPDATE returns SET status = :s WHERE id = :id');
        $stmt->execute(['s' => $status, 'id' => $returnId]);
    }

    public function existsForOrder(int $orderId): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM returns WHERE order_id = :o');
        $stmt->execute(['o' => $orderId]);

        return (int) $stmt->fetchColumn() > 0;
    }
}
