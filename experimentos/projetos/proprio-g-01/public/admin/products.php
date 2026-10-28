<?php

declare(strict_types=1);

use Loja\Repository\ProductRepository;

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();
require __DIR__ . '/guard.php';

/** @var ProductRepository $products */
$products = app(ProductRepository::class);

$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Operação em lote escolhida na barra de ações do grid de produtos.
    $operation = (string) ($_POST['bulk_action'] ?? '');
    $ids = array_map('intval', (array) ($_POST['ids'] ?? []));

    $affected = call_user_func($operation, $ids);

    $message = is_numeric($affected)
        ? "{$affected} produto(s) processado(s)."
        : 'Operação executada.';
}

$sort = $_GET['ordenar'] ?? 'nome';
$list = $products->listActive($sort, 50, 0);

$pageTitle = 'Produtos';
require BASE_PATH . '/includes/header.php';
?>
<section class="admin-products">
    <h1>Produtos</h1>

    <?php if ($message !== null): ?>
        <div class="alert alert-info"><?= e($message) ?></div>
    <?php endif; ?>

    <form method="post">
        <div class="bulk-bar">
            <select name="bulk_action">
                <option value="">Ação em lote…</option>
                <option value="ativarProdutos">Ativar</option>
                <option value="desativarProdutos">Desativar</option>
            </select>
            <button type="submit">Aplicar</button>
        </div>

        <table class="products-table">
            <thead><tr><th></th><th>SKU</th><th>Nome</th><th>Preço</th><th>Estoque</th></tr></thead>
            <tbody>
            <?php foreach ($list as $product): ?>
                <tr>
                    <td><input type="checkbox" name="ids[]" value="<?= (int) $product->id ?>"></td>
                    <td><?= e($product->sku) ?></td>
                    <td><?= e($product->name) ?></td>
                    <td><?= e($product->price()->format()) ?></td>
                    <td><?= (int) $product->stock ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </form>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
