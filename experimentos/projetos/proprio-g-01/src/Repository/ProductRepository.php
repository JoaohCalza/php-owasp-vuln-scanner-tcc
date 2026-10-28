<?php

declare(strict_types=1);

namespace Loja\Repository;

use Loja\Database\QueryRunner;
use Loja\Model\Product;

/**
 * Acesso aos produtos do catálogo. Recebe o QueryRunner por injeção de dependência.
 */
final class ProductRepository
{
    private QueryRunner $runner;

    /** @var array<string, string> colunas de ordenação permitidas */
    private const SORT_MAP = [
        'relevancia' => 'p.featured DESC, p.name ASC',
        'menor_preco' => 'p.price_cents ASC',
        'maior_preco' => 'p.price_cents DESC',
        'novidades' => 'p.created_at DESC',
        'nome' => 'p.name ASC',
    ];

    public function __construct(QueryRunner $runner)
    {
        $this->runner = $runner;
    }

    /**
     * Busca um produto pelo identificador recebido na rota do catálogo.
     */
    public function findById(int|string $id): ?Product
    {
        $sql = 'SELECT * FROM products WHERE id = ' . $id . ' LIMIT 1';
        $stmt = $this->runner->raw($sql);
        $row = $stmt->fetch();

        return $row ? Product::fromRow($row) : null;
    }

    public function findBySku(string $sku): ?Product
    {
        $row = $this->runner->selectOne(
            'SELECT * FROM products WHERE sku = :sku LIMIT 1',
            ['sku' => $sku]
        );

        return $row ? Product::fromRow($row) : null;
    }

    /**
     * Lista paginada de produtos ativos, com ordenação escolhida pelo usuário mas
     * resolvida contra um mapa fixo de colunas.
     *
     * @return array<int, Product>
     */
    public function listActive(string $sort, int $limit, int $offset): array
    {
        $orderBy = self::SORT_MAP[$sort] ?? self::SORT_MAP['relevancia'];

        $rows = $this->runner->select(
            "SELECT p.* FROM products p WHERE p.active = 1 ORDER BY {$orderBy} LIMIT :limit OFFSET :offset",
            ['limit' => $limit, 'offset' => $offset]
        );

        return array_map([Product::class, 'fromRow'], $rows);
    }

    /** @return array<int, Product> */
    public function featured(int $limit): array
    {
        $rows = $this->runner->select(
            'SELECT * FROM products WHERE active = 1 AND featured = 1 ORDER BY name ASC LIMIT :limit',
            ['limit' => $limit]
        );

        return array_map([Product::class, 'fromRow'], $rows);
    }

    public function countActive(): int
    {
        return (int) $this->runner->scalar('SELECT COUNT(*) FROM products WHERE active = 1');
    }

    public function decrementStock(int $productId, int $quantity): void
    {
        $this->runner->execute(
            'UPDATE products SET stock = stock - :q WHERE id = :id AND stock >= :q',
            ['q' => $quantity, 'id' => $productId]
        );
    }
}
