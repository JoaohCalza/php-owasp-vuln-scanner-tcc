<?php

declare(strict_types=1);

use Loja\Model\Order;
use Loja\Service\OrderService;

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();
require __DIR__ . '/guard.php';

/** @var OrderService $orderService */
$orderService = app(OrderService::class);

$status = $_GET['status'] ?? '';
$customerId = $_GET['cliente'] ?? '';
$sort = $_GET['ordenar'] ?? 'recentes';

$orders = $orderService->filterOrders($status, $customerId, $sort);

$pageTitle = 'Pedidos';
require BASE_PATH . '/includes/header.php';
?>
<section class="admin-orders">
    <h1>Pedidos</h1>

    <form method="get" class="filter-bar">
        <select name="status">
            <option value="">Todos os status</option>
            <?php foreach (Order::statuses() as $option): ?>
                <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e(ucfirst($option)) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="cliente" placeholder="ID do cliente" value="<?= e($customerId) ?>">
        <button type="submit">Filtrar</button>
    </form>

    <table class="orders-table">
        <thead><tr><th>Referência</th><th>Cliente</th><th>Status</th><th>Total</th><th>Data</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $order): ?>
            <tr>
                <td><?= e($order->reference) ?></td>
                <td>#<?= (int) $order->customerId ?></td>
                <td><?= e($order->statusLabel()) ?></td>
                <td><?= e($order->total()->format()) ?></td>
                <td><?= e(format_date($order->createdAt)) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
