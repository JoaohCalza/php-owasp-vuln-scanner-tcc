<?php

declare(strict_types=1);

use Loja\Repository\OrderRepository;
use Loja\Repository\ProductRepository;
use Loja\Service\OrderService;

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();
require __DIR__ . '/guard.php';

/** @var ProductRepository $products */
$products = app(ProductRepository::class);
/** @var OrderRepository $orders */
$orders = app(OrderRepository::class);
/** @var OrderService $orderService */
$orderService = app(OrderService::class);

$recent = $orders->search('', 'created_at');
$summary = $orderService->summarize($recent);
$productCount = $products->countActive();

$pageTitle = 'Painel';
require BASE_PATH . '/includes/header.php';
?>
<section class="admin-dashboard">
    <h1>Painel administrativo</h1>

    <div class="kpi-row">
        <div class="kpi"><span class="kpi-value"><?= (int) $productCount ?></span><span class="kpi-label">Produtos ativos</span></div>
        <div class="kpi"><span class="kpi-value"><?= count($recent) ?></span><span class="kpi-label">Pedidos recentes</span></div>
    </div>

    <h2>Pedidos por status</h2>
    <table class="summary-table">
        <tbody>
        <?php foreach ($summary as $status => $count): ?>
            <tr><th><?= e(ucfirst($status)) ?></th><td><?= (int) $count ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <nav class="admin-links">
        <a href="/public/admin/products.php">Produtos</a>
        <a href="/public/admin/orders.php">Pedidos</a>
        <a href="/public/admin/reports.php">Relatórios</a>
        <a href="/public/admin/settings.php">Configurações</a>
        <a href="/public/admin/tools.php">Ferramentas</a>
    </nav>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
