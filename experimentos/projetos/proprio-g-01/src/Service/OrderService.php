<?php

declare(strict_types=1);

namespace Loja\Service;

use Loja\Model\Order;
use Loja\Repository\OrderRepository;





final class OrderService
{
    private OrderRepository $orders;


    private const ORDER_COLUMNS = [
        'recentes' => 'created_at',
        'valor' => 'subtotal_cents',
        'cliente' => 'customer_id',
    ];

    public function __construct(OrderRepository $orders)
    {
        $this->orders = $orders;
    }






    public function filterOrders(string $status, string $customerId, string $sort): array
    {
        $conditions = [];

        if ($status !== '') {
            $conditions[] = "status = '" . $status . "'";
        }

        if ($customerId !== '') {
            $conditions[] = 'customer_id = ' . (int) $customerId;
        }

        $where = implode(' AND ', $conditions);
        $orderColumn = self::ORDER_COLUMNS[$sort] ?? 'created_at';

        return $this->orders->search($where, $orderColumn);
    }

    public function advance(int $orderId, string $target): bool
    {
        if (!in_array($target, Order::statuses(), true)) {
            return false;
        }

        $this->orders->updateStatus($orderId, $target);

        return true;
    }





    public function summarize(array $orders): array
    {
        $summary = array_fill_keys(Order::statuses(), 0);

        foreach ($orders as $order) {
            $summary[$order->status] = ($summary[$order->status] ?? 0) + 1;
        }

        return $summary;
    }
}
