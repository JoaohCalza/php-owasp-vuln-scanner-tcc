<?php

use Escola\Repository\ClassroomRepository;
use Escola\Repository\EnrollmentRepository;
use Escola\Repository\StudentRepository;
use Escola\Service\EnrollmentService;

$allowedProfiles = ['secretaria', 'coordenacao'];

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/guard.php';

$year = current_year($config);
$students = new StudentRepository($database);
$classrooms = new ClassroomRepository($database);
$service = new EnrollmentService(
    new EnrollmentRepository($database),
    $classrooms,
    $students,
    $config['caminhos']['matriculas']
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    try {
        if ($acao === 'matricular') {
            $aluno = $students->findByRegistration(post_string('matricula', 12));
            if ($aluno === null) {
                throw new RuntimeException('Nenhum aluno com essa matrícula.');
            }
            $service->enroll((int) $aluno['id'], (int) ($_POST['turma_id'] ?? 0), $year);
            flash_set('success', 'Matrícula realizada.');
        } elseif ($acao === 'documento') {
            $categoria = $_POST['categoria'] ?? 'outros';
            $service->attachDocument((int) ($_POST['id'] ?? 0), $categoria, $_FILES['arquivo'] ?? []);
            flash_set('success', 'Documento anexado à matrícula.');
        }
    } catch (RuntimeException $error) {
        flash_set('danger', $error->getMessage());
    }
    redirect('matriculas.php');
}

$pagina = $service->page($year, query_int('pagina', 1), (int) $config['itens_por_pagina']);
$turmas = $classrooms->all($year);
$categorias = ['certidao' => 'Certidão de nascimento', 'transferencia' => 'Declaração de transferência', 'historico' => 'Histórico escolar', 'outros' => 'Outros'];

page_header('Matrículas ' . $year, 'matriculas.php');
?>
<div class="row g-4">
    <div class="col-lg-8">
        <table class="table table-sm align-middle">
            <thead>
            <tr><th>Código</th><th>Data</th><th>Aluno</th><th>Turma</th><th>Situação</th></tr>
            </thead>
            <tbody>
            <?php foreach ($pagina['itens'] as $item): ?>
                <tr>
                    <td><?= (int) $item['id'] ?></td>
                    <td><?= e(format_date($item['data_matricula'])) ?></td>
                    <td><?= e($item['aluno']) ?> <code class="small"><?= e($item['matricula']) ?></code></td>
                    <td><?= e($item['turma']) ?></td>
                    <td><?= status_badge($item['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?= pagination_links($pagina['pagina'], $pagina['paginas']) ?>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <h2 class="h6">Nova matrícula</h2>
                <form method="post">
                    <input type="hidden" name="acao" value="matricular">
                    <input class="form-control mb-2" name="matricula" placeholder="Nº de matrícula do aluno" required>
                    <select class="form-select mb-2" name="turma_id" required>
                        <?php foreach ($turmas as $turma): ?>
                            <option value="<?= (int) $turma['id'] ?>"><?= e($turma['nome']) ?> (<?= (int) $turma['matriculados'] ?>/<?= (int) $turma['vagas'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-primary w-100">Matricular</button>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <h2 class="h6">Anexar documento à matrícula</h2>
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="acao" value="documento">
                    <input class="form-control mb-2" type="number" name="id" placeholder="Código da matrícula" required>
                    <select class="form-select mb-2" name="categoria">
                        <?php foreach ($categorias as $valor => $rotulo): ?>
                            <option value="<?= e($valor) ?>"><?= e($rotulo) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input class="form-control mb-2" type="file" name="arquivo" accept="application/pdf" required>
                    <button class="btn btn-outline-primary w-100">Enviar PDF</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php
page_footer();
