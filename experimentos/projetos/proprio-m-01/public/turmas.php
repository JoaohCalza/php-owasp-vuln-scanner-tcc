<?php

use Escola\Repository\ClassroomRepository;

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/guard.php';

$year = current_year($config);
$classrooms = new ClassroomRepository($database);

$serie = $_GET['serie'] ?? '';
if ($serie !== '') {
    $turmas = $classrooms->bySeries($serie, $year);
} else {
    $turmas = $classrooms->all($year);
}
$series = $classrooms->seriesList();

$porTurno = [];
foreach ($turmas as $turma) {
    $porTurno[$turma['turno']][] = $turma;
}

page_header('Turmas ' . $year, 'turmas.php');
?>
<form class="row g-2 mb-4" method="get">
    <div class="col-md-4">
        <select class="form-select" name="serie" onchange="this.form.submit()">
            <option value="">Todas as séries</option>
            <?php foreach ($series as $option): ?>
                <option value="<?= e($option) ?>"<?= $option === $serie ? ' selected' : '' ?>><?= e($option) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</form>

<?php foreach ($config['turnos'] as $codigo => $rotulo): ?>
    <?php if (empty($porTurno[$codigo])) {
        continue;
    } ?>
    <h2 class="h5 mt-3"><?= e($rotulo) ?></h2>
    <div class="row row-cols-1 row-cols-md-3 g-3">
        <?php foreach ($porTurno[$codigo] as $turma): ?>
            <div class="col">
                <div class="card h-100">
                    <div class="card-body">
                        <h3 class="h6 card-title mb-1">
                            <a href="alunos.php?turma=<?= (int) $turma['id'] ?>"><?= e($turma['nome']) ?></a>
                        </h3>
                        <p class="small text-muted mb-2"><?= e($turma['serie']) ?> · Sala <?= e((string) ($turma['sala'] ?? '-')) ?></p>
                        <?php if (isset($turma['matriculados'])): ?>
                            <div class="progress" style="height: 6px">
                                <div class="progress-bar" style="width: <?= min(100, (int) round(100 * $turma['matriculados'] / max(1, (int) $turma['vagas']))) ?>%"></div>
                            </div>
                            <p class="small mt-1 mb-0"><?= (int) $turma['matriculados'] ?> de <?= (int) $turma['vagas'] ?> vagas</p>
                        <?php endif; ?>
                        <?php if (!empty($turma['professor_regente'])): ?>
                            <p class="small mt-1 mb-0">Regente: <?= e($turma['professor_regente']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>
<?php if ($turmas === []): ?>
    <p class="text-muted">Nenhuma turma cadastrada para o filtro escolhido.</p>
<?php endif; ?>
<?php
page_footer();
