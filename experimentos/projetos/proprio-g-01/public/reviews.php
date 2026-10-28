<?php

declare(strict_types=1);

use Loja\Repository\ProductRepository;
use Loja\Service\ReviewService;

require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

/** @var ProductRepository $products */
$products = app(ProductRepository::class);
/** @var ReviewService $reviewService */
$reviewService = app(ReviewService::class);

$productId = (int) ($_GET['produto'] ?? 0);
$sort = $_GET['ordenar'] ?? 'created_at DESC';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (int) ($_SESSION['customer_id'] ?? 0) > 0) {
    $reviewService->submit($productId, (int) $_SESSION['customer_id'], [
        'author' => $_POST['author'] ?? 'Cliente',
        'rating' => $_POST['rating'] ?? 5,
        'comment' => $_POST['comment'] ?? '',
    ]);
    flash('success', 'Avaliação enviada para moderação.');
}

$product = $products->findBySku((string) $productId);
$reviews = $reviewService->forProduct($productId, $sort);
$summary = $reviewService->summary($productId);

$pageTitle = 'Avaliações';
require BASE_PATH . '/includes/header.php';
?>
<section class="reviews-page">
    <h1>Avaliações<?= $product !== null ? ' — ' . e($product->name) : '' ?></h1>

    <div class="reviews-summary">
        <span class="average"><?= e((string) $summary['average']) ?></span>
        <span class="count">(<?= (int) $summary['total'] ?> avaliações)</span>
    </div>

    <div class="sort-bar">
        <a href="?produto=<?= (int) $productId ?>&amp;ordenar=created_at%20DESC">Mais recentes</a>
        <a href="?produto=<?= (int) $productId ?>&amp;ordenar=rating%20DESC">Melhor nota</a>
    </div>

    <ul class="review-list">
    <?php foreach ($reviews as $review): ?>
        <li class="review-item">
            <span class="stars"><?= $review->stars() ?></span>
            <strong><?= e($review->author) ?></strong>
            <p><?= nl2br(e($review->comment)) ?></p>
            <time><?= e(format_date($review->createdAt)) ?></time>
        </li>
    <?php endforeach; ?>
    </ul>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
