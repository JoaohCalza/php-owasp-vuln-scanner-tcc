<?php

use Escola\Repository\ClassroomRepository;
use Escola\Repository\GradeRepository;
use Escola\Repository\SubjectRepository;
use Escola\Service\GradeService;

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/guard.php';

$year = current_year($config);
$classrooms = new ClassroomRepository($database);
$service = new GradeService(
    new GradeRepository($database),
    new SubjectRepository($database),
    (float) ($config['media_aprovacao'] ?? 6),
    (float) ($config['media_recuperacao'] ?? 4)
);

$turmaId = query_int('turma');
$disciplinaId = query_int('disciplina');
$bimestre = max(1, min(4, query_int('bimestre', 1)));
$ordem = $_GET['ordem'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $turmaId > 0 && $disciplinaId > 0) {
    $result = $service->record(
        $disciplinaId,
        $bimestre,
        is_array($_POST['nota'] ?? null) ? $_POST['nota'] : [],
        is_array($_POST['recuperacao'] ?? null) ? $_POST['recuperacao'] : []
    );
    if ($result['erros'] !== []) {
        flash_set('warning', count($result['erros']) . ' nota(s) inválida(s) foram ignoradas. Use valores de 0 a 10.');
    }
    flash_set('success', $result['salvas'] . ' nota(s) salvas.');
    redirect(sprintf('notas.php?turma=%d&disciplina=%d&bimestre=%d', $turmaId, $disciplinaId, $bimestre));
}

$turmas = $classrooms->all($year);
$disciplinas = $service->subjectsFor($currentUser);
$planilha = [];

if ($turmaId > 0 && $disciplinaId > 0) {
    $planilha = $service->classSheet($turmaId, $disciplinaId, $bimestre, $ordem);
}

page_header('Lançamento de notas', 'notas.php');
?>
<form class="row g-2 mb-3" method="get">
    <div class="col-md-4">
        <select class="form-select" name="turma" required>
            <option value="">Turma</option>
            <?php foreach ($turmas as $turma): ?>
                <option value="<?= (int) $turma['id'] ?>"<?= (int) $turma['id'] === $turmaId ? ' selected' : '' ?>><?= e($turma['nome']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <select class="form-select" name="disciplina" required>
            <option value="">Disciplina</option>
            <?php foreach ($disciplinas as $disciplina): ?>
                <option value="<?= (int) $disciplina['id'] ?>"<?= (int) $disciplina['id'] === $disciplinaId ? ' selected' : '' ?>><?= e($disciplina['nome']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select class="form-select" name="bimestre">
            <?php for ($b = 1; $b <= 4; $b++): ?>
                <option value="<?= $b ?>"<?= $b === $bimestre ? ' selected' : '' ?>><?= e(term_label($b)) ?></option>
            <?php endfor; ?>
        </select>
    </div>
    <div class="col-md-2 d-grid">
        <button class="btn btn-primary">Abrir planilha</button>
    </div>
</form>

<?php if ($planilha !== []): ?>
    <?php $base = sprintf('notas.php?turma=%d&disciplina=%d&bimestre=%d', $turmaId, $disciplinaId, $bimestre); ?>
    <form method="post">
        <table class="table table-sm align-middle">
            <thead>
            <tr>
                <th><a href="<?= e($base . '&ordem=a.matricula') ?>">Matrícula</a></th>
                <th><a href="<?= e($base . '&ordem=a.nome') ?>">Aluno</a></th>
                <th style="width: 110px"><a href="<?= e($base . '&ordem=n.nota DESC') ?>">Nota</a></th>
                <th style="width: 110px">Recuperação</th>
                <th>Final</th>
                <th>Situação</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($planilha as $linha): ?>
                <?php $aid = (int) $linha['aluno_id']; ?>
                <tr>
                    <td><code><?= e($linha['matricula']) ?></code></td>
                    <td><?= e($linha['nome']) ?></td>
                    <td><input class="form-control form-control-sm" name="nota[<?= $aid ?>]" value="<?= e(format_grade($linha['nota'])) ?>"></td>
                    <td><input class="form-control form-control-sm" name="recuperacao[<?= $aid ?>]" value="<?= e($linha['recuperacao'] === null ? '' : format_grade($linha['recuperacao'])) ?>"></td>
                    <td class="fw-bold"><?= e(format_grade($linha['final'])) ?></td>
                    <td><?= status_badge($linha['situacao']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="text-end">
            <button class="btn btn-success" type="submit">Salvar notas</button>
        </div>
    </form>
<?php elseif ($turmaId > 0): ?>
    <p class="text-muted">Nenhum aluno ativo na turma selecionada.</p>
<?php endif; ?>
<?php
page_footer();
