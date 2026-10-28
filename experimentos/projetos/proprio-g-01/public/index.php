<?php

declare(strict_types=1);

use Loja\Repository\CategoryRepository;
use Loja\Repository\ProductRepository;

require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

/** @var ProductRepository $products */
$products = app(ProductRepository::class);
/** @var CategoryRepository $categories */
$categories = app(CategoryRepository::class);

$featured = $products->featured(config('catalog.featured_limit', 8));
$menu = $categories->listActive();

// A seção em destaque da home é escolhida por um parâmetro, validado contra a lista fixa.
$section = $_GET['secao'] ?? 'destaques';
$allowedSections = ['destaques', 'ofertas', 'novidades'];

$pageTitle = 'Início';
require BASE_PATH . '/includes/header.php';
?>
<section class="hero">
    <h1>Bem-vindo à <?= e(config('app.name')) ?></h1>
    <p>As melhores ofertas em um só lugar.</p>
</section>

<nav class="category-menu">
    <ul>
    <?php foreach ($menu as $category): ?>
        <li><a href="/public/category.php?slug=<?= e($category->slug) ?>"><?= e($category->name) ?></a></li>
    <?php endforeach; ?>
    </ul>
</nav>

<section class="home-section">
<?php
if (in_array($section, $allowedSections, true)) {
    include BASE_PATH . '/templates/home/' . $section . '.php';
}
?>
</section>

<section class="featured">
    <h2>Destaques</h2>
    <div class="product-grid">
    <?php foreach ($featured as $product): ?>
        <article class="product-card">
            <a href="/public/product.php?id=<?= (int) $product->id ?>">
                <h3><?= e($product->name) ?></h3>
                <p class="price"><?= e($product->price()->format()) ?></p>
            </a>
        </article>
    <?php endforeach; ?>
    </div>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
