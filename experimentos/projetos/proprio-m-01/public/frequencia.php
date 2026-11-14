<?php

use Escola\Repository\AttendanceRepository;
use Escola\Service\AttendanceService;

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/guard.php';

$service = new AttendanceService(new AttendanceRepository($database));
$dias = $_GET['dias'] ?? '7';
$ausencias = $service->recentAbsences($dias);

$historico = [];
if (isset($_GET['legado'])) {
    require __DIR__ . '/../includes/legacy_db.php';
    $turmaLegado = addslashes($_GET['legado']);
    $sql = "SELECT c.data_aula, c.codigo, al.nome FROM chamada c JOIN aluno al ON al.id = c.aluno_id WHERE c.turma_id = " . $turmaLegado . " ORDER BY c.data_aula DESC LIMIT 200";
    $historico = $legacy->query($sql)->fetchAll();
    $legacy = null;
}

page_header('Frequência', 'frequencia.php');
?>
<div class="row g-4">
    <div class="col-lg-6">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="h5">Faltas recentes</h2>
            <form method="get" class="d-flex gap-1">
                <select class="form-select form-select-sm" name="dias" onchange="this.form.submit()">
                    <?php foreach ([7, 15, 30, 60] as $opcao): ?>
                        <option value="<?= $opcao ?>"<?= (string) $opcao === $dias ? ' selected' : '' ?>>Últimos <?= $opcao ?> dias</option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>
        <table class="table table-sm">
            <thead><tr><th>Data</th><th>Aluno</th><th>Turma</th><th>Tipo</th></tr></thead>
            <tbody>
            <?php foreach ($ausencias as $falta): ?>
                <tr>
                    <td><?= e(format_date($falta['data_aula'])) ?></td>
                    <td><?= e($falta['nome']) ?></td>
                    <td><?= e($falta['turma']) ?></td>
                    <td><?= $falta['status'] === 'J' ? 'Justificada' : 'Falta' ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($ausencias === []): ?>
                <tr><td colspan="4" class="text-muted text-center">Nenhuma falta no período.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="col-lg-6">
        <h2 class="h5">Diário de classe anterior a 2024</h2>
        <form class="input-group mb-2" method="get">
            <input class="form-control" name="legado" placeholder="Código da turma no diário antigo">
            <button class="btn btn-outline-secondary">Consultar</button>
        </form>
        <?php if ($historico !== []): ?>
            <table class="table table-sm">
                <thead><tr><th>Data</th><th>Aluno</th><th>Registro</th></tr></thead>
                <tbody>
                <?php foreach ($historico as $registro): ?>
                    <tr>
                        <td><?= e(format_date($registro['data_aula'])) ?></td>
                        <td><?= e($registro['nome']) ?></td>
                        <td><?= e(legacy_status_label((string) $registro['codigo'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php elseif (isset($_GET['legado'])): ?>
            <p class="text-muted small">Nenhum registro encontrado para a turma informada.</p>
        <?php endif; ?>
    </div>
</div>
<?php
page_footer();
