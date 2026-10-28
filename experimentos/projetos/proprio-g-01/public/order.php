<?php

declare(strict_types=1);

use Loja\Repository\OrderItemRepository;
use Loja\Repository\OrderRepository;

require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

$customerId = (int) ($_SESSION['customer_id'] ?? 0);

if ($customerId === 0) {
    header('Location: /public/login.php');
    exit;
}

/** @var OrderRepository $orders */
$orders = app(OrderRepository::class);
/** @var OrderItemRepository $items */
$items = app(OrderItemRepository::class);

$orderId = (int) ($_GET['id'] ?? 0);
$order = $orders->findById($orderId);

if ($order === null || $order->customerId !== $customerId) {
    http_response_code(404);
    $pageTitle = 'Pedido não encontrado';
    require BASE_PATH . '/includes/header.php';
    echo '<p class="empty">Pedido não encontrado.</p>';
    require BASE_PATH . '/includes/footer.php';
    exit;
}

$lines = $items->findByOrder($orderId);

$pageTitle = 'Pedido ' . $order->reference;
require BASE_PATH . '/includes/header.php';
?>
<section class="order-view">
    <h1>Pedido <?= e($order->reference) ?></h1>
    <p class="status">Status: <strong><?= e($order->statusLabel()) ?></strong></p>
    <p class="date">Realizado em <?= e(format_date($order->createdAt)) ?></p>

    <table class="order-items">
        <thead><tr><th>Produto</th><th>Qtd.</th><th>Unitário</th><th>Total</th></tr></thead>
        <tbody>
        <?php foreach ($lines as $line): ?>
            <tr>
                <td><?= e($line->name) ?></td>
                <td><?= (int) $line->quantity ?></td>
                <td><?= e($line->unitPrice()->format()) ?></td>
                <td><?= e($line->lineTotal()->format()) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><th colspan="3">Subtotal</th><td><?= e($order->subtotal()->format()) ?></td></tr>
            <tr><th colspan="3">Frete</th><td><?= e($order->shipping()->format()) ?></td></tr>
            <tr><th colspan="3">Total</th><td><?= e($order->total()->format()) ?></td></tr>
        </tfoot>
    </table>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
