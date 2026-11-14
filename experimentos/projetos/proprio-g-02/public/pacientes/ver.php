<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Request;

require_login();

$dados = app_patient_controller()->show(Request::fromArrays($_GET));
if ($dados === null) {
    http_response_code(404);
    $pageTitle = 'Paciente não encontrado';
    require __DIR__ . '/../../includes/layout/header.php';
    echo '<div class="alert alert-warning">Paciente não encontrado.</div>';
    require __DIR__ . '/../../includes/layout/footer.php';
    exit;
}

$paciente = $dados['paciente'];
$pageTitle = $paciente->name;
require __DIR__ . '/../../includes/layout/header.php';
?>
<div class="d-flex justify-content-between align-items-start mb-3">
    <div>
        <h1 class="h3 mb-0"><?= e($paciente->name) ?></h1>
        <span class="text-muted"><?= (int) $dados['idade'] ?> anos<?= $dados['menor'] ? ' · menor de idade' : '' ?></span>
    </div>
    <div class="btn-group">
        <a class="btn btn-outline-primary" href="<?= e(url('/pacientes/editar.php', ['id' => $paciente->id])) ?>">Editar</a>
        <a class="btn btn-outline-primary" href="<?= e(url('/agenda/nova.php', ['paciente' => $paciente->id])) ?>">Agendar</a>
        <a class="btn btn-outline-primary" href="<?= e(url('/prontuario/ver.php', ['paciente' => $paciente->id])) ?>">Prontuário</a>
    </div>
</div>
<dl class="row">
    <dt class="col-sm-3">CPF</dt><dd class="col-sm-9"><?= e(mask_cpf($paciente->cpf)) ?></dd>
    <dt class="col-sm-3">Nascimento</dt><dd class="col-sm-9"><?= e(date_br($paciente->birthDate)) ?></dd>
    <dt class="col-sm-3">E-mail</dt><dd class="col-sm-9"><?= e($paciente->email ?? '-') ?></dd>
    <dt class="col-sm-3">Telefone</dt><dd class="col-sm-9"><?= e($paciente->phone ?? '-') ?></dd>
    <dt class="col-sm-3">Convênio</dt>
    <dd class="col-sm-9"><?= $paciente->hasInsurance() ? 'Carteirinha ' . e($paciente->insuranceCard) : 'Particular' ?></dd>
</dl>
<?php require __DIR__ . '/../../includes/layout/footer.php';
