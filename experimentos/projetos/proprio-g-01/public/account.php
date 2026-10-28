<?php

declare(strict_types=1);

use Loja\Repository\CustomerRepository;
use Loja\Repository\OrderRepository;

require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

$customerId = (int) ($_SESSION['customer_id'] ?? 0);

if ($customerId === 0) {
    header('Location: /public/login.php');
    exit;
}

/** @var CustomerRepository $customers */
$customers = app(CustomerRepository::class);
/** @var OrderRepository $orders */
$orders = app(OrderRepository::class);

$customer = $customers->findById($customerId);
$history = $orders->findByCustomer($customerId);

$pageTitle = 'Minha conta';
require BASE_PATH . '/includes/header.php';
?>
<section class="account-page">
    <h1>Olá, <?= e($customer?->firstName() ?? 'cliente') ?></h1>

    <h2>Seus pedidos</h2>
    <?php if ($history === []): ?>
        <p class="empty">Você ainda não fez pedidos.</p>
    <?php else: ?>
        <table class="orders-table">
            <thead><tr><th>Pedido</th><th>Data</th><th>Status</th><th>Total</th></tr></thead>
            <tbody>
            <?php foreach ($history as $order): ?>
                <tr>
                    <td><?= e($order->reference) ?></td>
                    <td><?= e(format_date($order->createdAt)) ?></td>
                    <td><?= e($order->statusLabel()) ?></td>
                    <td><?= e($order->total()->format()) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
