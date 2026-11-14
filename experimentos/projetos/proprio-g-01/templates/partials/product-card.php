<?php
declare(strict_types=1);






?>
<article class="product-card">
    <a class="product-link" href="/public/product.php?id=<?= (int) $product->id ?>">
        <div class="product-thumb">
            <?php if ($product->image !== null): ?>
                <img src="<?= e($product->image) ?>" alt="<?= e($product->name) ?>">
            <?php else: ?>
                <span class="no-image">sem imagem</span>
            <?php endif; ?>
        </div>
        <h3 class="product-name"><?= e($product->name) ?></h3>
        <p class="product-price"><?= e($product->price()->format()) ?></p>
    </a>
    <a class="wishlist-toggle" href="/public/wishlist.php?action=toggle&amp;product_id=<?= (int) $product->id ?>">♥</a>
</article>
