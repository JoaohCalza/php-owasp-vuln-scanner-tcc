<?php

use Escola\Repository\AttendanceRepository;
use Escola\Repository\ClassroomRepository;
use Escola\Repository\GuardianRepository;
use Escola\Repository\StudentRepository;
use Escola\Service\AttendanceService;
use Escola\Service\StudentService;

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/guard.php';

$year = current_year($config);
$id = query_int('id');
$students = new StudentService(
    new StudentRepository($database),
    new ClassroomRepository($database),
    new GuardianRepository($database)
);
$aluno = $students->profile($id);

if ($aluno === null) {
    http_response_code(404);
    page_header('Aluno não encontrado');
    alert('warning', 'O aluno solicitado não existe ou foi removido.');
    page_footer();
    exit;
}

$attendanceRepo = new AttendanceRepository($database);
$totais = $attendanceRepo->totalsForStudent($id, $year);
$percentual = (new AttendanceService($attendanceRepo))->percentage($totais['aulas'], $totais['faltas']);

page_header('Ficha do aluno', 'alunos.php');
?>
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h4 mb-1"><?= e($aluno['nome']) ?></h2>
                <p class="text-muted mb-3">
                    Matrícula <code><?= e($aluno['matricula']) ?></code> ·
                    <?= $aluno['idade'] !== null ? (int) $aluno['idade'] . ' anos' : 'idade não informada' ?>
                </p>
                <dl class="row mb-0">
                    <dt class="col-sm-4">Nascimento</dt>
                    <dd class="col-sm-8"><?= e(format_date($aluno['data_nascimento'])) ?></dd>
                    <dt class="col-sm-4">Turma</dt>
                    <dd class="col-sm-8">
                        <?php if (!empty($aluno['turma_id'])): ?>
                            <?= e($aluno['turma_nome']) ?>
                            (<?= e($config['turnos'][$aluno['turno']] ?? (string) $aluno['turno']) ?>)
                        <?php else: ?>
                            Sem turma
                        <?php endif; ?>
                    </dd>
                    <dt class="col-sm-4">Situação</dt>
                    <dd class="col-sm-8"><?= e(ucfirst($aluno['situacao'])) ?></dd>
                    <dt class="col-sm-4">Frequência no ano</dt>
                    <dd class="col-sm-8">
                        <?= e(format_percent($percentual)) ?>
                        (<?= (int) $totais['faltas'] ?> faltas, <?= (int) $totais['justificadas'] ?> justificadas)
                    </dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <h3 class="h5">Responsáveis</h3>
        <?php foreach ($aluno['responsaveis'] as $responsavel): ?>
            <div class="border rounded p-2 mb-2">
                <strong><?= e($responsavel['nome']) ?></strong>
                <?php if ($responsavel['principal']): ?><span class="badge bg-info ms-1">Principal</span><?php endif; ?>
                <div class="small text-muted"><?= e($responsavel['parentesco']) ?></div>
                <div class="small"><?= e($responsavel['telefone']) ?> · <?= e($responsavel['email']) ?></div>
            </div>
        <?php endforeach; ?>
        <div class="d-grid gap-2 mt-3">
            <a class="btn btn-outline-secondary" href="boletim.php?aluno=<?= (int) $id ?>">Ver boletim</a>
            <a class="btn btn-outline-secondary" href="documentos.php?aluno=<?= (int) $id ?>">Documentos</a>
        </div>
    </div>
</div>
<?php
page_footer();
