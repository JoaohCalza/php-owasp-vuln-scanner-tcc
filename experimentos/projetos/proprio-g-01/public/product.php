<?php

declare(strict_types=1);

use Loja\Repository\ProductRepository;
use Loja\Service\Renderer;

require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

/** @var ProductRepository $products */
$products = app(ProductRepository::class);
/** @var Renderer $renderer */
$renderer = app(Renderer::class);

$id = $_GET['id'] ?? '0';

$product = $products->findById($id);

if ($product === null) {
    http_response_code(404);
    $pageTitle = 'Produto não encontrado';
    require BASE_PATH . '/includes/header.php';
    echo '<p class="empty">O produto solicitado não existe ou saiu de linha.</p>';
    require BASE_PATH . '/includes/footer.php';
    exit;
}

$pageTitle = $product->name;
require BASE_PATH . '/includes/header.php';
?>
<article class="product-detail">
    <?php if (isset($_GET['ref'])): ?>
        <p class="referral">Você chegou por: <?= $_GET['ref'] ?></p>
    <?php endif; ?>

    <h1><?= e($product->name) ?></h1>
    <p class="sku">Código: <?= e($product->sku) ?></p>
    <div class="price-box">
        <span class="price"><?= e($product->price()->format()) ?></span>
        <?= $renderer->stockBadge($product->stock) ?>
    </div>

    <div class="description">
        <?= nl2br(e($product->description)) ?>
    </div>

    <form method="post" action="/public/cart.php">
        <input type="hidden" name="product_id" value="<?= (int) $product->id ?>">
        <label>Quantidade <input type="number" name="quantity" value="1" min="1" max="20"></label>
        <button type="submit" name="action" value="add">Adicionar ao carrinho</button>
    </form>
</article>
<?php
require BASE_PATH . '/includes/footer.php';
