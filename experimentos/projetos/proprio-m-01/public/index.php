<?php

use Escola\Repository\EventRepository;
use Escola\Repository\GradeRepository;
use Escola\Repository\StudentRepository;

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/guard.php';

$year = current_year($config);
$students = new StudentRepository($database);
$events = new EventRepository($database);
$grades = new GradeRepository($database);

$cards = [
    'Alunos ativos' => $students->countActive(),
    'Turmas' => (int) $database->scalar('SELECT COUNT(*) FROM turmas WHERE ano_letivo = ' . $year),
    'Matrículas no ano' => (int) $database->scalar('SELECT COUNT(*) FROM matriculas WHERE ano_letivo = ' . $year),
    'Professores' => (int) $database->scalar('SELECT COUNT(*) FROM professores WHERE ativo = 1'),
];

$currentTerm = (int) ceil((int) date('n') / 3);
$currentTerm = max(1, min(4, $currentTerm));
$pending = $grades->pendingEntries($currentTerm);
$upcoming = $events->upcoming(6);

$aviso = strip_tags($_GET['aviso'] ?? '');

page_header('Painel da secretaria', 'index.php');
?>
<?php if ($aviso !== ''): ?>
    <div class="alert alert-secondary d-flex align-items-center"
         title="<?= $aviso ?>">
        <span class="me-2">ℹ</span> Há um aviso para você. Passe o mouse para ler.
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <?php foreach ($cards as $label => $value): ?>
        <div class="col-6 col-lg-3">
            <div class="card text-center h-100">
                <div class="card-body">
                    <div class="display-6"><?= (int) $value ?></div>
                    <div class="text-muted small"><?= e($label) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <h2 class="h5">Lançamentos pendentes · <?= e(term_label($currentTerm)) ?></h2>
        <table class="table table-sm">
            <thead><tr><th>Turma</th><th>Disciplina</th><th class="text-end">Pendentes</th></tr></thead>
            <tbody>
            <?php foreach (array_slice($pending, 0, 10) as $row): ?>
                <tr>
                    <td><?= e($row['turma']) ?></td>
                    <td><?= e($row['disciplina']) ?></td>
                    <td class="text-end"><?= (int) $row['pendentes'] ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($pending === []): ?>
                <tr><td colspan="3" class="text-muted text-center">Todas as notas do bimestre foram lançadas.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="col-lg-6">
        <h2 class="h5">Próximos eventos</h2>
        <ul class="list-group list-group-flush">
            <?php foreach ($upcoming as $event): ?>
                <li class="list-group-item px-0">
                    <span class="badge bg-light text-dark me-1"><?= e(format_date($event['data'], 'd/m')) ?></span>
                    <?= e($event['titulo']) ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <a class="small" href="calendario.php">Ver calendário completo</a>
    </div>
</div>
<?php
page_footer();
