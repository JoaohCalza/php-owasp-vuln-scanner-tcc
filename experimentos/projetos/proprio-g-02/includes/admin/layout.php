<?php

declare(strict_types=1);

$abasAdmin = [
    'resumo' => 'Resumo',
    'usuarios' => 'Usuários',
    'fila' => 'Fila de integrações',
];
$painel = $painel ?? 'resumo';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Administração</h1>
    <a class="btn btn-sm btn-outline-secondary" href="/admin/manutencao.php">Manutenção</a>
</div>

<ul class="nav nav-tabs mb-3">
    <?php foreach ($abasAdmin as $chaveAba => $rotuloAba): ?>
        <li class="nav-item">
            <a class="nav-link<?= $chaveAba === $painel ? ' active' : '' ?>" href="<?= e(url('/admin/index.php', ['painel' => $chaveAba])) ?>">
                <?= e($rotuloAba) ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>

<div class="tab-content border border-top-0 p-3 bg-white">
    <?php require __DIR__ . '/panel.php'; ?>
</div>
