<?php

declare(strict_types=1);

/** @var \Clinica\Support\Paginator $paginador */
$baseUrl = $baseUrl ?? '';
$filtros = $filtros ?? [];
?>
<nav class="d-flex justify-content-between align-items-center mt-3">
    <span class="small text-muted"><?= e($paginador->summary()) ?></span>
    <ul class="pagination pagination-sm mb-0">
        <?php if ($paginador->hasPrevious()): ?>
            <li class="page-item">
                <a class="page-link" href="<?= e(url($baseUrl, $filtros + ['pagina' => $paginador->page() - 1])) ?>">&laquo;</a>
            </li>
        <?php endif; ?>
        <?php foreach ($paginador->window() as $numero): ?>
            <li class="page-item<?= $numero === $paginador->page() ? ' active' : '' ?>">
                <a class="page-link" href="<?= e(url($baseUrl, $filtros + ['pagina' => $numero])) ?>"><?= $numero ?></a>
            </li>
        <?php endforeach; ?>
        <?php if ($paginador->hasNext()): ?>
            <li class="page-item">
                <a class="page-link" href="<?= e(url($baseUrl, $filtros + ['pagina' => $paginador->page() + 1])) ?>">&raquo;</a>
            </li>
        <?php endif; ?>
    </ul>
</nav>
