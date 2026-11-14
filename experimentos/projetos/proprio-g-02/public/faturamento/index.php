<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Repository\InsuranceRepository;
use Clinica\Repository\InvoiceRepository;
use Clinica\Service\BillingService;

require_role('admin', 'faturamento');

$faturamento = new BillingService(new InvoiceRepository(app_db()), new InsuranceRepository(app_db()));

$competencia = (string) ($_GET['competencia'] ?? date('Y-m'));
$convenioId = isset($_GET['convenio']) && $_GET['convenio'] !== '' ? (int) $_GET['convenio'] : null;

$guias = $faturamento->invoicesFor($competencia, $convenioId);
$resumo = $faturamento->summarize($guias);

$pageTitle = 'Faturamento';
require __DIR__ . '/../../includes/layout/header.php';
?>
<div class="d-flex justify-content-between mb-3">
    <h1 class="h3">Faturamento</h1>
    <a class="btn btn-outline-secondary" href="/faturamento/regras.php">Regras por convênio</a>
</div>
<form class="row g-2 align-items-end mb-3" method="get">
    <div class="col-md-3"><?php campo_select('competencia', $faturamento->competences(), $competencia, 'Competência'); ?></div>
    <div class="col-md-4"><?php campo_select('convenio', ['' => 'Todos'] + $faturamento->insuranceOptions(), (string) $convenioId, 'Convênio'); ?></div>
    <div class="col-auto"><button class="btn btn-primary">Filtrar</button></div>
</form>
<div class="row g-3 mb-3">
    <div class="col"><div class="card card-body"><span class="small text-muted">Guias</span><strong><?= (int) $resumo['guias'] ?></strong></div></div>
    <div class="col"><div class="card card-body"><span class="small text-muted">Bruto</span><strong><?= e(money($resumo['bruto'])) ?></strong></div></div>
    <div class="col"><div class="card card-body"><span class="small text-muted">Glosa</span><strong><?= e(money($resumo['glosa'])) ?></strong></div></div>
    <div class="col"><div class="card card-body"><span class="small text-muted">Líquido</span><strong><?= e(money($resumo['liquido'])) ?></strong></div></div>
</div>
<table class="table table-sm">
    <thead><tr><th>Guia</th><th>Convênio</th><th>Emissão</th><th class="text-end">Valor</th><th class="text-end">Glosa</th><th>Situação</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($guias as $guia): ?>
        <tr>
            <td><?= e($guia->number) ?></td>
            <td><?= e($guia->insuranceName) ?></td>
            <td><?= e(date_br($guia->issuedAt)) ?></td>
            <td class="text-end"><?= e(money($guia->amountCents)) ?></td>
            <td class="text-end"><?= e(money($guia->glossCents)) ?></td>
            <td><?= status_badge($guia->status) ?></td>
            <td><a href="<?= e(url('/faturamento/guia.php', ['arquivo' => $guia->fileName()])) ?>">PDF</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/../../includes/layout/footer.php';
