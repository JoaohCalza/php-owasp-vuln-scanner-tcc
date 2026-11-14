<?php

declare(strict_types=1);

$geradoEm = date('d/m/Y H:i');
$responsavel = current_user()['nome'] ?? 'Sistema';
$secoes = $secoes ?? [];
?>
<section class="report-frame border rounded p-3 mb-4">
    <?php include dirname(__DIR__) . '/templates/reports/header.php'; ?>

    <p class="text-muted small mb-3">
        Gerado em <?= e($geradoEm) ?> por <?= e($responsavel) ?>.
    </p>

    <?php if ($secoes === []): ?>
        <div class="alert alert-light">Nenhum relatório disponível para o seu perfil.</div>
    <?php else: ?>
        <div class="list-group">
            <?php foreach ($secoes as $chave => $secao): ?>
                <a class="list-group-item list-group-item-action" href="<?= e(url('/relatorios/ver.php', ['tipo' => $chave])) ?>">
                    <strong><?= e($secao['titulo']) ?></strong>
                    <span class="d-block small text-muted"><?= e($secao['descricao']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
