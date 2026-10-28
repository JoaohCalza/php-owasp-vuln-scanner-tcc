<?php

declare(strict_types=1);

use Loja\Repository\ReviewRepository;

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();
require __DIR__ . '/guard.php';

/** @var ReviewRepository $reviews */
$reviews = app(ReviewRepository::class);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reviewId = (int) ($_POST['review_id'] ?? 0);
    $decision = (string) ($_POST['decision'] ?? '');

    if ($reviewId > 0 && $decision === 'aprovar') {
        $reviews->approve($reviewId);
        flash('success', 'Avaliação aprovada.');
    } elseif ($reviewId > 0 && $decision === 'rejeitar') {
        $reviews->reject($reviewId);
        flash('info', 'Avaliação rejeitada.');
    }

    header('Location: /public/admin/reviews.php');
    exit;
}

$pending = $reviews->listPending();

$pageTitle = 'Moderação de avaliações';
require BASE_PATH . '/includes/header.php';
?>
<section class="admin-reviews">
    <h1>Avaliações pendentes</h1>

    <?php if ($pending === []): ?>
        <p class="empty">Nenhuma avaliação aguardando moderação.</p>
    <?php else: ?>
        <ul class="moderation-list">
        <?php foreach ($pending as $review): ?>
            <li class="moderation-item">
                <span class="stars"><?= $review->stars() ?></span>
                <strong><?= e($review->author) ?></strong>
                <p><?= nl2br(e($review->comment)) ?></p>
                <form method="post">
                    <input type="hidden" name="review_id" value="<?= (int) $review->id ?>">
                    <button type="submit" name="decision" value="aprovar">Aprovar</button>
                    <button type="submit" name="decision" value="rejeitar">Rejeitar</button>
                </form>
            </li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
