<?php

use Escola\Repository\ClassroomRepository;
use Escola\Repository\GuardianRepository;
use Escola\Repository\StudentRepository;
use Escola\Service\StudentService;

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/guard.php';

$year = current_year($config);
$classrooms = new ClassroomRepository($database);
$service = new StudentService(new StudentRepository($database), $classrooms, new GuardianRepository($database));

$busca = $_GET['busca'] ?? '';
$turmaId = query_int('turma');
$situacao = $_GET['situacao'] ?? '';

$rows = $service->search($busca, $turmaId, $situacao);
$page = $service->paginate($rows, query_int('pagina', 1), (int) ($config['itens_por_pagina'] ?? 20));
$turmas = $classrooms->all($year);

page_header('Alunos', 'alunos.php');
?>
<form class="row g-2 mb-3" method="get" action="alunos.php">
    <div class="col-md-5">
        <input class="form-control" type="search" name="busca" placeholder="Nome ou matrícula" value="<?= e($busca) ?>">
    </div>
    <div class="col-md-3">
        <select class="form-select" name="turma">
            <option value="">Todas as turmas</option>
            <?php foreach ($turmas as $turma): ?>
                <option value="<?= (int) $turma['id'] ?>"<?= (int) $turma['id'] === $turmaId ? ' selected' : '' ?>>
                    <?= e($turma['nome']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select class="form-select" name="situacao">
            <option value="">Situação</option>
            <?php foreach (StudentService::SITUATIONS as $option): ?>
                <option value="<?= e($option) ?>"<?= $option === $situacao ? ' selected' : '' ?>><?= e(ucfirst($option)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2 d-grid">
        <button class="btn btn-primary" type="submit">Filtrar</button>
    </div>
</form>

<?php if ($busca !== ''): ?>
    <p class="text-muted">Resultados para "<?= e($busca) ?>": <?= (int) $page['total'] ?> aluno(s).</p>
<?php endif; ?>

<div class="d-flex justify-content-end gap-2 mb-2">
    <a class="btn btn-sm btn-outline-secondary" href="exportar.php?dados=alunos">Exportar CSV</a>
</div>

<table class="table table-hover align-middle">
    <thead>
    <tr>
        <th>Matrícula</th>
        <th>Nome</th>
        <th>Nascimento</th>
        <th>Turma</th>
        <th>Situação</th>
        <th></th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($page['itens'] as $aluno): ?>
        <tr>
            <td><code><?= e($aluno['matricula']) ?></code></td>
            <td><?= e($aluno['nome']) ?></td>
            <td><?= e(format_date($aluno['data_nascimento'])) ?></td>
            <td><?= e($aluno['turma_nome'] ?? '-') ?></td>
            <td><?= e(ucfirst($aluno['situacao'])) ?></td>
            <td class="text-end">
                <a class="btn btn-sm btn-outline-primary" href="aluno.php?id=<?= (int) $aluno['id'] ?>">Ficha</a>
                <a class="btn btn-sm btn-outline-secondary" href="boletim.php?aluno=<?= (int) $aluno['id'] ?>">Boletim</a>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if ($page['itens'] === []): ?>
        <tr><td colspan="6" class="text-center text-muted">Nenhum aluno encontrado.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
<?= pagination_links($page['pagina'], $page['paginas'], ['busca' => $busca, 'turma' => $turmaId, 'situacao' => $situacao]) ?>
<?php
page_footer();
