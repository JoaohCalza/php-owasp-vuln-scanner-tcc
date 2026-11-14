<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

require_role('admin', 'faturamento');

$controller = app_billing_controller();
$convenioId = (int) ($_GET['convenio'] ?? $_POST['convenio_id'] ?? 0);
$simulacao = null;
$mensagem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['acao'] ?? '') === 'salvar') {
        $salvo = $controller->saveRule($_POST);
        $mensagem = $salvo['ok'] ? 'Regra salva.' : $salvo['erro'];
    } else {
        $simulacao = $controller->simulate($_POST);
    }
}

$regras = $controller->rulesOf($convenioId);
$pageTitle = 'Regras de faturamento';
require __DIR__ . '/../../includes/layout/header.php';
?>
<h1 class="h3 mb-3">Regras de faturamento</h1>
<?php if ($mensagem !== null): ?><div class="alert alert-info"><?= e($mensagem) ?></div><?php endif; ?>
<form method="post" class="row g-3 mb-4">
    <div class="col-md-4"><?php campo_select('convenio_id', $controller->insuranceOptions(), $convenioId, 'Convênio'); ?></div>
    <div class="col-md-8"><?php campo_texto('formula', e($_POST['formula'] ?? '{valor_base} * {porte}'), 'Fórmula'); ?></div>
    <?php foreach ($controller->variables() as $variavel): ?>
        <div class="col-md-2"><?php campo_texto($variavel, e($_POST[$variavel] ?? '1'), $variavel); ?></div>
    <?php endforeach; ?>
    <div class="col-md-6"><?php campo_texto('descricao', e($_POST['descricao'] ?? ''), 'Descrição (para salvar)'); ?></div>
    <div class="col-12">
        <button class="btn btn-outline-primary" name="acao" value="simular">Simular</button>
        <button class="btn btn-primary" name="acao" value="salvar">Salvar regra</button>
    </div>
</form>
<?php if ($simulacao !== null): ?>
    <div class="alert <?= $simulacao['ok'] ? 'alert-success' : 'alert-danger' ?>">
        <?= $simulacao['ok'] ? 'Resultado: ' . e(number_format($simulacao['resultado'], 2, ',', '.')) : e($simulacao['erro']) ?>
    </div>
<?php endif; ?>
<table class="table table-sm">
    <thead><tr><th>Prioridade</th><th>Descrição</th><th>Fórmula</th></tr></thead>
    <tbody>
    <?php foreach ($regras as $regra): ?>
        <tr><td><?= (int) $regra['prioridade'] ?></td><td><?= e($regra['descricao']) ?></td><td><code><?= e($regra['formula']) ?></code></td></tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/../../includes/layout/footer.php';
