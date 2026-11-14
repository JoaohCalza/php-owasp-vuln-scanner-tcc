<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Request;

require_role('admin', 'faturamento');

$request = Request::fromArrays($_GET);
$relatorio = app_report_controller()->show($request);

$pageTitle = $relatorio['titulo'] ?? 'Relatório';
require __DIR__ . '/../../includes/layout/header.php';

if (isset($relatorio['erro'])) {
    echo '<div class="alert alert-warning">' . e($relatorio['erro']) . '</div>';
    require __DIR__ . '/../../includes/layout/footer.php';
    exit;
}
?>
<div class="d-flex justify-content-between align-items-center mb-2">
    <h1 class="h3 mb-0"><?= e($relatorio['titulo']) ?></h1>
    <form method="post" action="/relatorios/exportar.php" class="d-flex gap-2">
        <input type="hidden" name="tipo" value="<?= e($relatorio['tipo']) ?>">
        <input class="form-control form-control-sm" name="arquivo" placeholder="Nome do arquivo">
        <button class="btn btn-sm btn-outline-secondary">Exportar PDF</button>
    </form>
</div>
<p class="text-muted"><?= e($relatorio['descricao']) ?></p>
<?php if ($relatorio['linhas'] === []): ?>
    <div class="alert alert-light">Nenhum dado no período.</div>
<?php else: ?>
    <table class="table table-sm table-striped">
        <thead><tr><?php foreach (array_keys($relatorio['linhas'][0]) as $coluna): ?><th><?= e(ucfirst($coluna)) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($relatorio['linhas'] as $linha): ?>
            <tr><?php foreach ($linha as $valor): ?><td><?= e($valor) ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
        <tr class="fw-bold"><?php foreach (array_keys($relatorio['linhas'][0]) as $coluna): ?><td><?= isset($relatorio['totais'][$coluna]) ? e(number_format($relatorio['totais'][$coluna], 0, ',', '.')) : '' ?></td><?php endforeach; ?></tr>
        </tfoot>
    </table>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/layout/footer.php';
