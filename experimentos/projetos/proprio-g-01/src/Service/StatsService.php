<?php

declare(strict_types=1);

namespace Loja\Service;

use Loja\Database\QueryRunner;

/**
 * Indicadores agregados para o painel administrativo. Todas as consultas são
 * parametrizadas e somente de leitura.
 */
final class StatsService
{
    private QueryRunner $runner;

    public function __construct(QueryRunner $runner)
    {
        $this->runner = $runner;
    }

    public function revenueBetween(string $from, string $to): int
    {
        return (int) $this->runner->scalar(
            'SELECT COALESCE(SUM(subtotal_cents), 0) FROM orders WHERE created_at BETWEEN :from AND :to',
            ['from' => $from, 'to' => $to]
        );
    }

    public function ordersCount(string $from, string $to): int
    {
        return (int) $this->runner->scalar(
            'SELECT COUNT(*) FROM orders WHERE created_at BETWEEN :from AND :to',
            ['from' => $from, 'to' => $to]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function topProducts(int $limit = 5): array
    {
        return $this->runner->select(
            'SELECT p.name, SUM(oi.quantity) AS sold
             FROM order_items oi
             INNER JOIN products p ON p.id = oi.product_id
             GROUP BY p.id, p.name
             ORDER BY sold DESC
             LIMIT :limit',
            ['limit' => $limit]
        );
    }

    public function averageTicket(string $from, string $to): float
    {
        $orders = $this->ordersCount($from, $to);

        if ($orders === 0) {
            return 0.0;
        }

        return round($this->revenueBetween($from, $to) / 100 / $orders, 2);
    }
}
