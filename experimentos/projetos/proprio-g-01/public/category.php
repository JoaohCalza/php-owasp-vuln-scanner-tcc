<?php

declare(strict_types=1);

use Loja\Repository\CategoryRepository;

require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

/** @var CategoryRepository $categories */
$categories = app(CategoryRepository::class);

$slug = $_GET['slug'] ?? '';
$order = $_GET['order'] ?? 'asc';

$category = $categories->findBySlug($slug);
$products = $categories->productsBySlug($slug, $order);

$pageTitle = $category?->name ?? 'Categoria';
require BASE_PATH . '/includes/header.php';
?>
<section class="category-page">
    <h1><?= e($pageTitle) ?></h1>

    <div class="sort-bar">
        <a href="?slug=<?= e($slug) ?>&amp;order=asc">Nome (A–Z)</a>
        <a href="?slug=<?= e($slug) ?>&amp;order=desc">Nome (Z–A)</a>
    </div>

    <?php if ($products === []): ?>
        <p class="empty">Nenhum produto encontrado nesta categoria.</p>
    <?php else: ?>
        <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <article class="product-card">
                <a href="/public/product.php?id=<?= (int) $product->id ?>">
                    <h3><?= e($product->name) ?></h3>
                    <p class="price"><?= e($product->price()->format()) ?></p>
                </a>
            </article>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
