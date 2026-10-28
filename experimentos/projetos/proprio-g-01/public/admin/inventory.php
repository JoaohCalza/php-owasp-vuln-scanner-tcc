<?php

declare(strict_types=1);

use Loja\Service\InventoryService;

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();
require __DIR__ . '/guard.php';

/** @var InventoryService $inventory */
$inventory = app(InventoryService::class);

$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = (int) ($_POST['product_id'] ?? 0);
    $type = (string) ($_POST['type'] ?? InventoryService::ADJUST);
    $quantity = (int) ($_POST['quantity'] ?? 0);
    $note = (string) ($_POST['note'] ?? '');

    if ($productId > 0 && in_array($type, [InventoryService::IN, InventoryService::OUT, InventoryService::ADJUST], true)) {
        $inventory->move($productId, $type, $quantity, $note);
        $message = 'Movimentação registrada. Saldo atual: ' . $inventory->currentStock($productId);
    }
}

$low = $inventory->lowStock(5);

$pageTitle = 'Estoque';
require BASE_PATH . '/includes/header.php';
?>
<section class="admin-inventory">
    <h1>Controle de estoque</h1>

    <?php if ($message !== null): ?>
        <div class="alert alert-info"><?= e($message) ?></div>
    <?php endif; ?>

    <form method="post" class="inventory-form">
        <label>Produto (ID) <input type="number" name="product_id" min="1"></label>
        <label>Tipo
            <select name="type">
                <option value="entrada">Entrada</option>
                <option value="saida">Saída</option>
                <option value="ajuste">Ajuste</option>
            </select>
        </label>
        <label>Quantidade <input type="number" name="quantity" min="1"></label>
        <label>Observação <input type="text" name="note"></label>
        <button type="submit">Registrar</button>
    </form>

    <h2>Produtos com estoque baixo</h2>
    <table class="low-stock-table">
        <thead><tr><th>SKU</th><th>Nome</th><th>Saldo</th></tr></thead>
        <tbody>
        <?php foreach ($low as $row): ?>
            <tr>
                <td><?= e((string) $row['sku']) ?></td>
                <td><?= e((string) $row['name']) ?></td>
                <td><?= (int) $row['stock'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
