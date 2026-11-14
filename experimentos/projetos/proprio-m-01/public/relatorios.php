<?php

use Escola\Repository\AttendanceRepository;
use Escola\Repository\ClassroomRepository;
use Escola\Repository\EnrollmentRepository;
use Escola\Repository\GradeRepository;
use Escola\Repository\StudentRepository;
use Escola\Repository\SubjectRepository;
use Escola\Service\EnrollmentService;
use Escola\Service\GradeService;
use Escola\Service\ReportService;

$allowedProfiles = ['secretaria', 'coordenacao'];

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/guard.php';

$classrooms = new ClassroomRepository($database);
$grades = new GradeRepository($database);
$reports = new ReportService(
    new EnrollmentService(
        new EnrollmentRepository($database),
        $classrooms,
        new StudentRepository($database),
        $config['caminhos']['matriculas']
    ),
    $classrooms,
    $grades,
    new AttendanceRepository($database),
    new GradeService($grades, new SubjectRepository($database), (float) $config['media_aprovacao'], (float) $config['media_recuperacao'])
);

$ano = $_GET['ano'] ?? (string) current_year($config);
$tipo = basename($_GET['tipo'] ?? 'matriculas');

$titulos = [
    'matriculas' => 'Situação das matrículas',
    'turmas' => 'Ocupação das turmas',
    'frequencia' => 'Alunos com baixa frequência',
];

$dados = $reports->build($tipo, $ano, $config);

page_header('Relatórios', 'relatorios.php');
?>
<ul class="nav nav-tabs mb-3">
    <?php foreach ($titulos as $chave => $rotulo): ?>
        <li class="nav-item">
            <a class="nav-link<?= $chave === $tipo ? ' active' : '' ?>" href="?tipo=<?= e($chave) ?>&amp;ano=<?= (int) $ano ?>"><?= e($rotulo) ?></a>
        </li>
    <?php endforeach; ?>
</ul>

<form class="row g-2 mb-3" method="get">
    <input type="hidden" name="tipo" value="<?= e($tipo) ?>">
    <div class="col-md-2">
        <input class="form-control" type="number" name="ano" value="<?= (int) $ano ?>" min="2015" max="2100">
    </div>
    <div class="col-md-2 d-grid"><button class="btn btn-primary">Atualizar</button></div>
</form>

<h2 class="h5"><?= e($titulos[$tipo] ?? 'Relatório') ?></h2>
<?php
include __DIR__ . '/../templates/relatorios/' . $tipo . '.php';
?>
<p class="small text-muted mt-4 d-print-none">
    Consultas executadas: <?= $database->queryCount() ?> · Gerado em <?= date('d/m/Y H:i') ?>
</p>
<?php
page_footer();
