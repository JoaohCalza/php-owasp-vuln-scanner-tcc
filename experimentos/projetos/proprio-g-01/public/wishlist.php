<?php

declare(strict_types=1);

use Loja\Service\WishlistService;

require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

/** @var WishlistService $wishlist */
$wishlist = app(WishlistService::class);

$ids = $_SESSION['wishlist'] ?? [];

if (($_GET['action'] ?? '') === 'toggle') {
    $ids = $wishlist->toggle($ids, (int) ($_GET['product_id'] ?? 0));
    $_SESSION['wishlist'] = $ids;
    flash('info', 'Lista de desejos atualizada.');
}

$products = $wishlist->hydrate($ids);

$pageTitle = 'Lista de desejos';
require BASE_PATH . '/includes/header.php';
?>
<section class="wishlist-page">
    <h1>Lista de desejos</h1>

    <?php if ($products === []): ?>
        <p class="empty">Sua lista de desejos está vazia.</p>
    <?php else: ?>
        <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <article class="product-card">
                <a href="/public/product.php?id=<?= (int) $product->id ?>">
                    <h3><?= e($product->name) ?></h3>
                    <p class="price"><?= e($product->price()->format()) ?></p>
                </a>
                <a class="remove" href="?action=toggle&amp;product_id=<?= (int) $product->id ?>">Remover</a>
            </article>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
