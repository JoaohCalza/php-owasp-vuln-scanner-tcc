<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Request;

$usuario = require_role('admin', 'recepcao');
$controller = app_appointment_controller();
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultado = $controller->book(Request::fromArrays($_GET, $_POST), (int) $usuario['id']);
    if ($resultado['ok']) {
        flash('success', 'Agendamento registrado.');
        redirect('/agenda/index.php', ['data' => (string) ($_POST['data'] ?? date('Y-m-d'))]);
    }
    $erro = $resultado['erro'];
}

$pacienteSelecionado = $controller->patientLookup(Request::fromArrays($_GET));
$medicos = app_schedule_service()->doctorOptions();
$tipos = ['consulta' => 'Consulta', 'retorno' => 'Retorno', 'procedimento' => 'Procedimento', 'teleconsulta' => 'Teleconsulta'];

$pageTitle = 'Novo agendamento';
require __DIR__ . '/../../includes/layout/header.php';
?>
<h1 class="h3 mb-3">Novo agendamento</h1>
<?php if ($erro !== null): ?><div class="alert alert-danger"><?= e($erro) ?></div><?php endif; ?>
<form method="post" class="row g-3" id="form-agendamento">
    <?= csrf_field() ?>
    <div class="col-md-6">
        <label class="form-label" for="paciente_id">Paciente</label>
        <select class="form-select" id="paciente_id" name="paciente_id" data-busca="/api/pacientes.php">
            <?php if ($pacienteSelecionado !== []): ?>
                <option value="<?= (int) $pacienteSelecionado['id'] ?>" selected><?= e($pacienteSelecionado['nome']) ?></option>
            <?php endif; ?>
        </select>
    </div>
    <div class="col-md-6"><?php campo_select('medico_id', $medicos, (int) ($_POST['medico_id'] ?? 0), 'Profissional'); ?></div>
    <div class="col-md-3">
        <label class="form-label" for="data">Data</label>
        <input class="form-control" type="date" id="data" name="data" value="<?= e($_POST['data'] ?? date('Y-m-d')) ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="hora">Horário</label>
        <select class="form-select" id="hora" name="hora" data-horarios="/api/agenda.php"></select>
    </div>
    <div class="col-md-3"><?php campo_select('tipo', $tipos, (string) ($_POST['tipo'] ?? 'consulta'), 'Tipo'); ?></div>
    <div class="col-12">
        <label class="form-label" for="observacao">Observação para a recepção</label>
        <textarea class="form-control" id="observacao" name="observacao" rows="3"><?= $_POST['observacao'] ?? '' ?></textarea>
    </div>
    <div class="col-12">
        <button class="btn btn-primary" type="submit">Agendar</button>
        <a class="btn btn-link" href="/agenda/index.php">Voltar</a>
    </div>
</form>
<?php require __DIR__ . '/../../includes/layout/footer.php';
