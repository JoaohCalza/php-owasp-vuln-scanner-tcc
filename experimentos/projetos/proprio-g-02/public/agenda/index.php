<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Request;

require_login();

$request = Request::fromArrays($_GET);
$agenda = app_appointment_controller()->day($request);
$agendamentos = $agenda['agendamentos'];

$pageTitle = 'Agenda do dia';
require __DIR__ . '/../../includes/layout/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Agenda de <?= e(date_br($agenda['dia'])) ?></h1>
    <div>
        <a class="btn btn-outline-secondary" href="<?= e(url('/agenda/imprimir.php', ['data' => $agenda['dia'], 'formato' => 'a4'])) ?>">Imprimir</a>
        <a class="btn btn-primary" href="/agenda/nova.php">Novo agendamento</a>
    </div>
</div>
<form class="row g-2 mb-3" method="get">
    <div class="col-md-3">
        <input class="form-control" type="date" name="data" value="<?= e($agenda['dia']) ?>">
    </div>
    <div class="col-md-4"><?php campo_select('medico', [0 => 'Todos os profissionais'] + $agenda['medicos'], $agenda['medico'], 'Profissional'); ?></div>
    <div class="col-md-2">
        <select class="form-select" name="sala">
            <option value="">Todas as salas</option>
            <?php foreach (['C1', 'C2', 'C3', 'PROC'] as $sala): ?>
                <option value="<?= e($sala) ?>"<?= $agenda['sala'] === $sala ? ' selected' : '' ?>><?= e($sala) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-outline-primary">Filtrar</button></div>
</form>
<?php
include __DIR__ . '/../../templates/agenda/dia_tabela.php';
require __DIR__ . '/../../includes/layout/footer.php';
