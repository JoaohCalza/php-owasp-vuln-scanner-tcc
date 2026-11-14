<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

require_role('admin');

$admin = app_admin_controller();
$resultado = null;
$acao = $_POST['acao'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($acao) {
        case 'ping':
            $resultado = $admin->connectivity((string) ($_POST['host'] ?? ''));
            break;
        case 'rota':
            $resultado = $admin->route((string) ($_POST['host'] ?? ''));
            break;
        case 'backup':
            $resultado = $admin->backup();
            break;
        case 'cache':
            $resultado = ['ok' => true, 'removidos' => app_cache()->flush()];
            break;
    }
}

$saude = $admin->health();
$pageTitle = 'Manutenção';
require __DIR__ . '/../../includes/layout/header.php';
?>
<h1 class="h3 mb-3">Manutenção</h1>
<div class="row g-4">
    <div class="col-md-6">
        <h2 class="h5">Conectividade com o laboratório</h2>
        <form method="post" class="d-flex gap-2 mb-3">
            <input class="form-control" name="host" placeholder="api.labcentral.local">
            <button class="btn btn-outline-primary" name="acao" value="ping">Ping</button>
            <button class="btn btn-outline-primary" name="acao" value="rota">Rota</button>
        </form>
        <?php if ($resultado !== null && in_array($acao, ['ping', 'rota'], true)): ?>
            <?php if (!$resultado['ok']): ?>
                <div class="alert alert-danger"><?= e($resultado['erro']) ?></div>
            <?php else: ?>
                <pre class="bg-dark text-light p-2 small"><?= e($acao === 'ping' ? implode("\n", $resultado['linhas']) : $resultado['saida']) ?></pre>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <div class="col-md-6">
        <h2 class="h5">Cópias de segurança</h2>
        <form method="post" class="mb-2"><button class="btn btn-primary" name="acao" value="backup">Gerar cópia agora</button>
            <button class="btn btn-outline-secondary" name="acao" value="cache">Limpar cache</button></form>
        <?php if ($resultado !== null && $acao === 'backup'): ?>
            <div class="alert <?= $resultado['ok'] ? 'alert-success' : 'alert-danger' ?>"><?= e($resultado['ok'] ? 'Cópia gerada: ' . $resultado['arquivo'] : $resultado['erro']) ?></div>
        <?php endif; ?>
        <ul class="list-group small">
            <?php foreach ($saude['backups_recentes'] as $copia): ?>
                <li class="list-group-item d-flex justify-content-between"><span><?= e($copia['arquivo']) ?></span><span><?= e($copia['criado_em']) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
<?php require __DIR__ . '/../../includes/layout/footer.php';
