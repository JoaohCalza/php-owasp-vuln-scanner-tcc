<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

require_role('admin');

$limite = filter_input(INPUT_GET, 'limite', FILTER_VALIDATE_INT, ['options' => ['default' => 100, 'min_range' => 10, 'max_range' => 500]]);
$eventos = app_audit()->latest((int) $limite);
$linhasLog = app_logger()->tail(50);

$pageTitle = 'Auditoria';
require __DIR__ . '/../../includes/layout/header.php';
?>
<h1 class="h3 mb-3">Auditoria</h1>
<p class="small text-muted">Exibindo os últimos <?= $limite ?> eventos.</p>
<table class="table table-sm">
    <thead><tr><th>Quando</th><th>Usuário</th><th>Ação</th><th>Entidade</th></tr></thead>
    <tbody>
    <?php foreach ($eventos as $evento): ?>
        <tr>
            <td><?= e(date_br($evento['registrado_em'], true)) ?></td>
            <td><?= e($evento['login'] ?? 'sistema') ?></td>
            <td><?= e($evento['acao']) ?></td>
            <td><?= e($evento['entidade']) ?> #<?= (int) $evento['entidade_id'] ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<h2 class="h5">Log da aplicação (hoje)</h2>
<pre class="bg-light p-2 small"><?= e(implode("\n", $linhasLog)) ?></pre>
<?php require __DIR__ . '/../../includes/layout/footer.php';
