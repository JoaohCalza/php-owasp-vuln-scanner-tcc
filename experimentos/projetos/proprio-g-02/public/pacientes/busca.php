<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Request;

require_login();

$request = Request::fromArrays($_GET);
$resultado = app_patient_controller()->search($request);

$pageTitle = 'Buscar paciente';
require __DIR__ . '/../../includes/layout/header.php';
?>
<h1 class="h3 mb-3">Buscar paciente</h1>
<form class="row g-2 mb-4" method="get">
    <div class="col-md-6">
        <input class="form-control" name="q" value="<?= e($resultado['termo']) ?>" placeholder="Nome ou CPF">
    </div>
    <div class="col-auto"><button class="btn btn-primary">Buscar</button></div>
</form>

<?php if ($resultado['termo'] !== '' && $resultado['resultados'] === []): ?>
    <div class="alert alert-light">Nenhum paciente encontrado para <strong><?= e($resultado['termo']) ?></strong>.</div>
<?php endif; ?>

<div class="list-group">
    <?php foreach ($resultado['resultados'] as $paciente): ?>
        <a class="list-group-item list-group-item-action" href="<?= e(url('/pacientes/ver.php', ['id' => $paciente->id])) ?>">
            <strong><?= e($paciente->name) ?></strong>
            <span class="small text-muted ms-2"><?= e(mask_cpf($paciente->cpf)) ?> · <?= $paciente->age() ?> anos</span>
        </a>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../../includes/layout/footer.php';
