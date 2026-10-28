<?php
declare(strict_types=1);

/**
 * Exibe uma nota de 0 a 5 em estrelas. Espera $rating (float) e, opcionalmente, $count.
 *
 * @var float $rating
 * @var int $count
 */
$rating = isset($rating) ? (float) $rating : 0.0;
$count = isset($count) ? (int) $count : 0;
$full = (int) floor($rating);
?>
<span class="rating" title="<?= e(number_format($rating, 1, ',', '.')) ?>">
    <?= str_repeat('★', $full) . str_repeat('☆', 5 - $full) ?>
    <?php if ($count > 0): ?>
        <span class="rating-count">(<?= $count ?>)</span>
    <?php endif; ?>
</span>
