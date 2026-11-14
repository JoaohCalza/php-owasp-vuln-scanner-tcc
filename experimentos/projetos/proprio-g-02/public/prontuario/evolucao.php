<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Request;
use Clinica\Service\RecordService;

$usuario = require_role('admin', 'medico');
$request = Request::fromArrays($_GET, $_POST);
$pacienteId = $request->int('paciente');
$erro = null;

if ($request->isPost()) {
    $controller = app_record_controller();
    $resultado = $request->get('form') === 'sinais'
        ? $controller->addVitals($request, $usuario)
        : $controller->addEntry($request, $usuario);

    if ($resultado['ok']) {
        flash('success', 'Registro incluído no prontuário.');
        redirect('/prontuario/ver.php', ['paciente' => $pacienteId]);
    }
    $erro = $resultado['erro'];
}

$tipos = array_combine(RecordService::ENTRY_TYPES, array_map(static fn (string $tipo): string => ucfirst(str_replace('_', ' ', $tipo)), RecordService::ENTRY_TYPES));

$pageTitle = 'Nova evolução';
require __DIR__ . '/../../includes/layout/header.php';
?>
<h1 class="h3 mb-3">Registro de atendimento</h1>
<?php if ($erro !== null): ?><div class="alert alert-danger"><?= e($erro) ?></div><?php endif; ?>
<div class="row">
    <form method="post" class="col-md-7">
        <input type="hidden" name="paciente" value="<?= $pacienteId ?>">
        <input type="hidden" name="form" value="evolucao">
        <div class="mb-3"><?php campo_select('tipo', $tipos, $request->get('tipo', 'evolucao'), 'Tipo de registro'); ?></div>
        <div class="mb-3">
            <label class="form-label" for="texto">Descrição</label>
            <textarea class="form-control" id="texto" name="texto" rows="8"><?= e($request->get('texto')) ?></textarea>
        </div>
        <div class="mb-3"><?php campo_texto('cid10', e($request->get('cid10')), 'CID-10', 'Ex.: J06.9'); ?></div>
        <button class="btn btn-primary">Registrar</button>
    </form>
    <form method="post" class="col-md-5">
        <input type="hidden" name="paciente" value="<?= $pacienteId ?>">
        <input type="hidden" name="form" value="sinais">
        <h2 class="h5">Sinais vitais</h2>
        <?php foreach (['pressao' => 'Pressão (120x80)', 'frequencia' => 'Frequência cardíaca', 'temperatura' => 'Temperatura', 'peso_kg' => 'Peso (kg)', 'altura_cm' => 'Altura (cm)'] as $campo => $rotulo): ?>
            <div class="mb-2"><?php campo_texto($campo, e($request->get($campo)), $rotulo); ?></div>
        <?php endforeach; ?>
        <button class="btn btn-outline-primary">Salvar sinais</button>
    </form>
</div>
<?php require __DIR__ . '/../../includes/layout/footer.php';
