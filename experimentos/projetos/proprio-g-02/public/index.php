<?php

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/auth.php';

$usuario = require_login();

$agenda = app_schedule_service();
$resumoHoje = $agenda->statusSummary(date('Y-m-d'));
$pacientes = app_patient_controller();
$exames = app_exam_service();

$pageTitle = 'Início';
require __DIR__ . '/../includes/layout/header.php';
?>
<h1 class="h3 mb-4">Bom dia, <?= e(strtok($usuario['nome'], ' ')) ?></h1>

<div class="row g-3 mb-4">
    <?php foreach ($resumoHoje as $situacao => $quantidade): ?>
        <div class="col">
            <div class="card text-center">
                <div class="card-body py-2">
                    <div class="fs-4"><?= (int) $quantidade ?></div>
                    <?= status_badge($situacao) ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php if (user_can('pacientes.ver')): ?>
    <?= $pacientes->dashboardWidgets() ?>
<?php endif; ?>

<?php if (user_can('exames.ver')): ?>
    <p class="text-muted">Prazo médio de liberação de exames: <?= e(number_format($exames->averageTurnaround(), 1, ',', '')) ?> dias.</p>
<?php endif; ?>
<?php require __DIR__ . '/../includes/layout/footer.php';
