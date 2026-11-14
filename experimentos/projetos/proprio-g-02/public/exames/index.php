<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Entity\Exam;
use Clinica\Infra\Http\Request;

require_login();

$termo = $_GET['termo'] ?? '';
$lista = app_exam_controller()->index(Request::fromArrays($_GET));

$pageTitle = 'Exames';
require __DIR__ . '/../../includes/layout/header.php';
?>
<div class="d-flex justify-content-between mb-3">
    <h1 class="h3">Exames</h1>
    <a class="btn btn-outline-secondary" href="/laboratorio/resultado.php">Consultar protocolo</a>
</div>
<ul class="nav nav-tabs mb-3">
    <?php foreach (Exam::STATUSES as $situacao): ?>
        <li class="nav-item">
            <a class="nav-link<?= $situacao === $lista['situacao'] ? ' active' : '' ?>" href="<?= e(url('/exames/index.php', ['situacao' => $situacao])) ?>"><?= e(ucfirst(str_replace('_', ' ', $situacao))) ?></a>
        </li>
    <?php endforeach; ?>
</ul>
<?php
$acaoBusca = '/exames/index.php';
$rotuloBusca = 'Buscar por exame ou paciente';
include __DIR__ . '/../../templates/partials/search_box.php';
?>
<table class="table table-sm">
    <thead><tr><th>Exame</th><th>Código TUSS</th><th>Solicitado</th><th>Situação</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($lista['exames'] as $exame): ?>
        <tr>
            <td><?= e($exame->description) ?></td>
            <td><?= e($exame->code) ?></td>
            <td><?= e(date_br($exame->requestedAt)) ?></td>
            <td><?= status_badge($exame->status) ?></td>
            <td class="text-end">
                <?php if ($exame->isReleased()): ?>
                    <a href="<?= e(url('/exames/laudo.php', ['exame' => $exame->id, 'arquivo' => $exame->reportFile])) ?>">Laudo</a>
                <?php elseif (user_can('exames.laudar')): ?>
                    <a href="<?= e(url('/exames/upload.php', ['exame' => $exame->id])) ?>">Enviar laudo</a>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<p class="small text-muted">Prazo médio de liberação: <?= e(number_format($lista['prazoMedio'], 1, ',', '')) ?> dias.</p>
<?php require __DIR__ . '/../../includes/layout/footer.php';
