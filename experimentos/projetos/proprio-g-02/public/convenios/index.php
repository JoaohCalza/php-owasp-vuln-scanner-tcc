<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Repository\InsuranceRepository;

require_login();

$busca = strip_tags(trim((string) ($_GET['busca'] ?? '')));
$repositorio = new InsuranceRepository(app_db());
$convenios = $busca === '' ? $repositorio->all() : $repositorio->searchByName($busca);

$pageTitle = 'Convênios';
require __DIR__ . '/../../includes/layout/header.php';
?>
<h1 class="h3 mb-3">Convênios</h1>
<form class="row g-2 align-items-end mb-3" method="get">
    <div class="col-md-5"><?php campo_texto('busca', $busca, 'Nome do convênio', 'Ex.: Unimed'); ?></div>
    <div class="col-auto"><button class="btn btn-primary">Filtrar</button></div>
</form>
<table class="table table-hover">
    <thead><tr><th>Convênio</th><th>Registro ANS</th><th>Prazo de pagamento</th><th>Situação</th></tr></thead>
    <tbody>
    <?php foreach ($convenios as $convenio): ?>
        <tr>
            <td><a href="<?= e(url('/convenios/ver.php', ['id' => $convenio['id']])) ?>"><?= e($convenio['nome']) ?></a></td>
            <td><?= e($convenio['registro_ans']) ?></td>
            <td><?= (int) $convenio['prazo_pagamento'] ?> dias</td>
            <td><?= $convenio['ativo'] ? 'Ativo' : 'Suspenso' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/../../includes/layout/footer.php';
