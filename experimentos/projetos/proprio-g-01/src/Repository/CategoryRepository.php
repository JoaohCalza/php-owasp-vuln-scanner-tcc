<?php

declare(strict_types=1);

namespace Loja\Repository;

use Loja\Database\Connection;
use Loja\Model\Category;
use Loja\Model\Product;
use PDO;

/**
 * Acesso às categorias e aos produtos de uma categoria. Usa a conexão PDO diretamente,
 * pois é um módulo mais antigo que o restante do catálogo.
 */
final class CategoryRepository
{
    private PDO $pdo;

    public function __construct(Connection $connection)
    {
        $this->pdo = $connection->pdo();
    }

    /** @return array<int, Category> */
    public function listActive(): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM categories WHERE active = 1 ORDER BY position ASC');
        $stmt->execute();

        return array_map([Category::class, 'fromRow'], $stmt->fetchAll());
    }

    public function findBySlug(string $slug): ?Category
    {
        $stmt = $this->pdo->prepare('SELECT * FROM categories WHERE slug = :slug LIMIT 1');
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();

        return $row ? Category::fromRow($row) : null;
    }

    /**
     * Lista os produtos de uma categoria identificada pelo slug vindo da rota amigável.
     *
     * @return array<int, Product>
     */
    public function productsBySlug(string $slug, string $order): array
    {
        $direction = strtoupper($order) === 'DESC' ? 'DESC' : 'ASC';

        $sql = "SELECT p.* FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                WHERE c.slug = '{$slug}' AND p.active = 1
                ORDER BY p.name {$direction}";

        $stmt = $this->pdo->query($sql);

        return array_map([Product::class, 'fromRow'], $stmt->fetchAll());
    }

    public function countProducts(int $categoryId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id AND active = 1');
        $stmt->execute(['id' => $categoryId]);

        return (int) $stmt->fetchColumn();
    }

    /** @param array<string, mixed> $data */
    public function insert(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO categories (name, slug, parent_id, position, active)
             VALUES (:name, :slug, :parent_id, :position, 1)'
        );
        $stmt->execute($data);

        return (int) $this->pdo->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $stmt = $this->pdo->prepare(
            'UPDATE categories SET name = :name, slug = :slug, position = :position WHERE id = :id'
        );
        $stmt->execute($data);
    }

    public function toggleActive(int $id, bool $active): void
    {
        $stmt = $this->pdo->prepare('UPDATE categories SET active = :a WHERE id = :id');
        $stmt->execute(['a' => $active ? 1 : 0, 'id' => $id]);
    }
}
