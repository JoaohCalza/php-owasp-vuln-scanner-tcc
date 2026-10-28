<?php

declare(strict_types=1);

namespace Loja\Repository;

use Loja\Database\Connection;
use Loja\Model\Review;
use PDO;

/**
 * Acesso às avaliações de produtos. A listagem da vitrine aceita uma ordenação
 * escolhida pelo visitante; a gravação e a moderação usam consultas parametrizadas.
 */
final class ReviewRepository
{
    private PDO $pdo;

    public function __construct(Connection $connection)
    {
        $this->pdo = $connection->pdo();
    }

    /**
     * Lista as avaliações aprovadas de um produto na ordem pedida pela vitrine.
     *
     * @return array<int, Review>
     */
    public function listForProduct(int $productId, string $order): array
    {
        $sql = 'SELECT * FROM reviews
                WHERE product_id = ' . $productId . ' AND approved = 1
                ORDER BY ' . $order;

        $stmt = $this->pdo->query($sql);

        return array_map([Review::class, 'fromRow'], $stmt->fetchAll());
    }

    public function averageRating(int $productId): float
    {
        $stmt = $this->pdo->prepare('SELECT AVG(rating) FROM reviews WHERE product_id = :p AND approved = 1');
        $stmt->execute(['p' => $productId]);

        return round((float) $stmt->fetchColumn(), 1);
    }

    public function countForProduct(int $productId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM reviews WHERE product_id = :p AND approved = 1');
        $stmt->execute(['p' => $productId]);

        return (int) $stmt->fetchColumn();
    }

    /** @param array<string, mixed> $data */
    public function insert(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO reviews (product_id, customer_id, author, rating, comment, approved, created_at)
             VALUES (:product_id, :customer_id, :author, :rating, :comment, 0, NOW())'
        );
        $stmt->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    public function approve(int $reviewId): void
    {
        $stmt = $this->pdo->prepare('UPDATE reviews SET approved = 1 WHERE id = :id');
        $stmt->execute(['id' => $reviewId]);
    }

    /** @return array<int, Review> */
    public function listPending(int $limit = 50): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM reviews WHERE approved = 0 ORDER BY created_at ASC LIMIT :limit');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_map([Review::class, 'fromRow'], $stmt->fetchAll());
    }

    public function reject(int $reviewId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM reviews WHERE id = :id AND approved = 0');
        $stmt->execute(['id' => $reviewId]);
    }
}
