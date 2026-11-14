<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';
require __DIR__ . '/../../includes/legacy/conexao.php';
require __DIR__ . '/../../includes/legacy/convenios.php';

require_login();

$id = mysqli_real_escape_string($legacy, (string) ($_GET['id'] ?? '0'));
$convenio = convenio_por_id($legacy, $id);

if ($convenio === null) {
    http_response_code(404);
    exit('Convênio não encontrado.');
}

$codigo = (int) $convenio['id'];
$planos = convenio_planos($legacy, $codigo);
$procedimentos = convenio_procedimentos($legacy, $codigo);
$indicadores = convenio_indicadores($legacy, $codigo);

$pageTitle = $convenio['nome'];
require __DIR__ . '/../../includes/layout/header.php';
?>
<h1 class="h3"><?= e($convenio['nome']) ?></h1>
<p class="text-muted">ANS <?= e($convenio['registro_ans']) ?> · tabela <?= e($convenio['tabela_preco']) ?> · pagamento em <?= (int) $convenio['prazo_pagamento'] ?> dias</p>
<div class="row g-3 mb-4">
    <div class="col"><div class="card card-body text-center"><strong><?= (int) $indicadores['guias'] ?></strong> guias em 12 meses</div></div>
    <div class="col"><div class="card card-body text-center"><strong><?= e(money($indicadores['faturado'])) ?></strong> faturado</div></div>
    <div class="col"><div class="card card-body text-center"><strong><?= e(number_format($indicadores['taxa_glosa'], 1, ',', '')) ?>%</strong> de glosa</div></div>
</div>
<h2 class="h5">Planos</h2>
<ul class="list-group mb-4">
    <?php foreach ($planos as $plano): ?>
        <li class="list-group-item"><?= e($plano['nome']) ?> · <?= e($plano['acomodacao']) ?><?= $plano['coparticipacao'] ? ' · com coparticipação' : '' ?></li>
    <?php endforeach; ?>
</ul>
<h2 class="h5">Procedimentos com preço negociado</h2>
<table class="table table-sm">
    <thead><tr><th>TUSS</th><th>Descrição</th><th class="text-end">Valor</th></tr></thead>
    <tbody>
    <?php foreach ($procedimentos as $procedimento): ?>
        <tr>
            <td><?= e($procedimento['codigo_tuss']) ?></td>
            <td><?= e($procedimento['descricao']) ?></td>
            <td class="text-end"><?= e(money((int) $procedimento['valor_centavos'])) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/../../includes/layout/footer.php';
