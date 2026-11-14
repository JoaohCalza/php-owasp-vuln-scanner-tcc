<?php

declare(strict_types=1);

$logoClinica = '/assets/logo.svg';
?>
<header class="d-flex align-items-center gap-3 mb-2">
    <img src="<?= e($logoClinica) ?>" alt="" width="48" height="48">
    <div>
        <h2 class="h4 mb-0"><?= $titulo ?></h2>
        <span class="small text-muted"><?= e(config('name')) ?> · Relatórios gerenciais</span>
    </div>
</header>
