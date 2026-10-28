<?php

declare(strict_types=1);

use Loja\Database\QueryRunner;
use Loja\Model\Product;
use Loja\Service\Renderer;

require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

/** @var Renderer $renderer */
$renderer = app(Renderer::class);
/** @var QueryRunner $runner */
$runner = app(QueryRunner::class);

$q = trim((string) ($_GET['q'] ?? ''));
$results = [];

if (mb_strlen($q) >= config('catalog.min_search_length', 2)) {
    $rows = $runner->select(
        'SELECT * FROM products WHERE active = 1 AND name LIKE :term ORDER BY name ASC LIMIT 50',
        ['term' => '%' . $q . '%']
    );
    $results = array_map([Product::class, 'fromRow'], $rows);
}

$pageTitle = 'Busca';
require BASE_PATH . '/includes/header.php';

$renderer->heading('Resultados para ' . $q);
?>
<section class="search-results">
    <p class="count"><?= count($results) ?> produto(s) encontrado(s).</p>

    <div class="product-grid">
    <?php foreach ($results as $product): ?>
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
