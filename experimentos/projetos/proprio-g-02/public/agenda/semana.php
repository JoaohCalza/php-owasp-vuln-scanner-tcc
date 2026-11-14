<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Service\ScheduleService;

require_login();

$referencia = new DateTimeImmutable(isset($_GET['semana']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['semana']) ? $_GET['semana'] : 'today');
$ordem = $_GET['ordem'] ?? '';
$semana = app_schedule_service()->week($referencia, $ordem);

$ordenacoes = [
    ScheduleService::class . '::compareByTime' => 'Horário',
    ScheduleService::class . '::compareByDoctor' => 'Profissional',
    ScheduleService::class . '::compareByPatient' => 'Paciente',
];
$diasSemana = ['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'];

$pageTitle = 'Agenda da semana';
require __DIR__ . '/../../includes/layout/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Semana de <?= e($referencia->modify('monday this week')->format('d/m/Y')) ?></h1>
    <form method="get" class="d-flex gap-2">
        <input type="hidden" name="semana" value="<?= e($referencia->format('Y-m-d')) ?>">
        <?php campo_select('ordem', $ordenacoes, $ordem, 'Ordenar por'); ?>
        <button class="btn btn-sm btn-outline-primary align-self-end">Aplicar</button>
    </form>
</div>
<div class="row row-cols-7 g-2">
    <?php $indice = 0; foreach ($semana as $dia => $itens): ?>
        <div class="col">
            <div class="card h-100">
                <div class="card-header small"><?= e($diasSemana[$indice++]) ?> <?= e(date('d/m', strtotime($dia))) ?></div>
                <ul class="list-group list-group-flush small">
                    <?php foreach ($itens as $item): ?>
                        <li class="list-group-item">
                            <strong><?= e($item->start()->format('H:i')) ?></strong> <?= e($item->patientName) ?>
                            <span class="d-block text-muted"><?= e($item->doctorName) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../../includes/layout/footer.php';
