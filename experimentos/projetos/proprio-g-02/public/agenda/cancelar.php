<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Request;

$usuario = require_role('admin', 'recepcao');
$request = Request::fromArrays($_GET, $_POST);

if ($request->isPost()) {
    $resultado = app_appointment_controller()->cancel($request, (int) $usuario['id']);
    flash($resultado['ok'] ? 'success' : 'danger', $resultado['ok'] ? 'Agendamento cancelado.' : $resultado['erro']);
    redirect('/agenda/index.php');
}

$pageTitle = 'Cancelar agendamento';
require __DIR__ . '/../../includes/layout/header.php';
?>
<h1 class="h3 mb-3">Cancelar agendamento nº <?= $request->int('id') ?></h1>
<form method="post" class="col-md-6">
    <input type="hidden" name="id" value="<?= $request->int('id') ?>">
    <label class="form-label" for="motivo">Motivo</label>
    <textarea class="form-control mb-3" id="motivo" name="motivo" rows="3" required></textarea>
    <button class="btn btn-danger" type="submit">Confirmar cancelamento</button>
    <a class="btn btn-link" href="/agenda/index.php">Voltar</a>
</form>
<?php require __DIR__ . '/../../includes/layout/footer.php';
