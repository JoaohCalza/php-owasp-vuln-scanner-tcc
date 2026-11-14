<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

require_role('admin', 'faturamento');

$titulo = $_GET['titulo'] ?? 'Relatórios gerenciais';
$secoes = app_report_controller()->catalog();

$pageTitle = 'Relatórios';
require __DIR__ . '/../../includes/layout/header.php';

require __DIR__ . '/../../includes/report_frame.php';
?>
<div class="card">
    <div class="card-header">Documentos para impressão</div>
    <div class="list-group list-group-flush">
        <?php foreach (app_report_controller()->documentModels() as $modelo => $rotulo): ?>
            <a class="list-group-item list-group-item-action" href="<?= e(url('/relatorios/modelo.php', ['modelo' => $modelo])) ?>"><?= e($rotulo) ?></a>
        <?php endforeach; ?>
    </div>
</div>
<?php require __DIR__ . '/../../includes/layout/footer.php';
