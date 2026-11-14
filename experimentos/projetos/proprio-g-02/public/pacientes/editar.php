<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Request;

$usuario = require_role('admin', 'recepcao');
$controller = app_patient_controller();
$request = Request::fromArrays($_GET, $_POST);
$erro = null;

if ($request->isPost()) {
    $resultado = $controller->save($request, (int) $usuario['id']);
    if ($resultado['ok']) {
        flash('success', 'Cadastro salvo.');
        redirect('/pacientes/ver.php', ['id' => $resultado['id']]);
    }
    $erro = $resultado['erro'];
    $form = $resultado['dados'];
} else {
    $form = $controller->form($request);
}

$convenios = app_billing_controller()->insuranceOptions();
$pageTitle = $form['id'] > 0 ? 'Editar paciente' : 'Novo paciente';
require __DIR__ . '/../../includes/layout/header.php';
?>
<h1 class="h3 mb-3"><?= e($pageTitle) ?></h1>
<?php if ($erro !== null): ?><div class="alert alert-danger"><?= e($erro) ?></div><?php endif; ?>
<form method="post" class="row g-3">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
    <div class="col-md-6"><?php campo_texto('nome', e($form['nome']), 'Nome completo'); ?></div>
    <div class="col-md-3"><?php campo_texto('cpf', e($form['cpf']), 'CPF', '000.000.000-00'); ?></div>
    <div class="col-md-3">
        <label class="form-label" for="data_nascimento">Nascimento</label>
        <input class="form-control" type="date" id="data_nascimento" name="data_nascimento" value="<?= e($form['data_nascimento']) ?>">
    </div>
    <div class="col-md-2"><?php campo_select('sexo', ['F' => 'Feminino', 'M' => 'Masculino', 'N' => 'Não informado'], $form['sexo'], 'Sexo'); ?></div>
    <div class="col-md-4"><?php campo_texto('email', e($form['email']), 'E-mail'); ?></div>
    <div class="col-md-3"><?php campo_texto('telefone', e($form['telefone']), 'Telefone', '(54) 99999-0000'); ?></div>
    <div class="col-md-3"><?php campo_select('convenio_id', ['' => 'Particular'] + $convenios, $form['convenio_id'], 'Convênio'); ?></div>
    <div class="col-md-3"><?php campo_texto('carteirinha', e($form['carteirinha']), 'Carteirinha'); ?></div>
    <div class="col-12">
        <button class="btn btn-primary" type="submit">Salvar</button>
        <a class="btn btn-link" href="/pacientes/index.php">Voltar</a>
    </div>
</form>
<?php require __DIR__ . '/../../includes/layout/footer.php';
