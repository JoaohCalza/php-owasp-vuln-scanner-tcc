<?php

use Escola\Repository\ClassroomRepository;
use Escola\Repository\EnrollmentRepository;
use Escola\Repository\GuardianRepository;
use Escola\Repository\StudentRepository;
use Escola\Service\ExportService;
use Escola\Service\StudentService;

$allowedProfiles = ['secretaria', 'coordenacao'];

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/guard.php';

$year = current_year($config);
$export = new ExportService();
$conjunto = ($_GET['dados'] ?? '') === 'matriculas' ? 'matriculas' : 'alunos';

if (!isset($_GET['gerar'])) {
    page_header('Exportar dados');
    ?>
    <form method="get" class="row g-3 col-lg-6">
        <input type="hidden" name="gerar" value="1">
        <div class="col-12">
            <label class="form-label">Conjunto de dados</label>
            <select class="form-select" name="dados">
                <option value="alunos"<?= $conjunto === 'alunos' ? ' selected' : '' ?>>Alunos</option>
                <option value="matriculas"<?= $conjunto === 'matriculas' ? ' selected' : '' ?>>Matrículas do ano</option>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Ordenação</label>
            <select class="form-select" name="ordem">
                <option value="nome">Nome</option>
                <option value="matricula">Matrícula</option>
                <option value="nascimento">Data de nascimento</option>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Formatação do texto</label>
            <select class="form-select" name="texto">
                <option value="">Como cadastrado</option>
                <option value="mb_strtoupper">MAIÚSCULAS</option>
                <option value="mb_strtolower">minúsculas</option>
                <option value="trim">Remover espaços</option>
            </select>
        </div>
        <div class="col-12">
            <button class="btn btn-primary">Baixar CSV</button>
        </div>
    </form>
    <?php
    page_footer();
    exit;
}

if ($conjunto === 'matriculas') {
    $rows = (new EnrollmentRepository($database))->listByYear($year, 5000, 0);
} else {
    $service = new StudentService(
        new StudentRepository($database),
        new ClassroomRepository($database),
        new GuardianRepository($database)
    );
    $rows = $service->search('', 0, '');
}

$rows = $export->sortRows($rows, $_GET['ordem'] ?? 'nome');
$csv = $export->toCsv($rows, $export->columnsFor($conjunto), $_GET['texto'] ?? '');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $export->fileName($conjunto) . '"');
header('Content-Length: ' . strlen($csv));
echo $csv;
