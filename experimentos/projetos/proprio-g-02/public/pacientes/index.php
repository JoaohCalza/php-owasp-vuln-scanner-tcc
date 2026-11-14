<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Repository\PatientRepository;
use Clinica\Support\ListParams;
use Clinica\Support\Paginator;

require_login();

$repositorio = new PatientRepository(app_db());
$porPagina = (int) config('per_page', 20);
$paginador = new Paginator($repositorio->countActive(), (int) ($_GET['pagina'] ?? 1), $porPagina);
$linhas = $repositorio->listPage('nome', ListParams::direction('asc'), $paginador->perPage(), $paginador->offset());

$pageTitle = 'Pacientes';
require __DIR__ . '/../../includes/layout/header.php';
?>
<div class="d-flex justify-content-between mb-3">
    <h1 class="h3">Pacientes</h1>
    <div>
        <a class="btn btn-outline-secondary" href="/pacientes/busca.php">Buscar</a>
        <a class="btn btn-primary" href="/pacientes/editar.php">Novo paciente</a>
    </div>
</div>
<p class="small text-muted">Página <?= (int) ($_GET['pagina'] ?? 1) ?> de <?= $paginador->lastPage() ?></p>
<table class="table table-striped">
    <thead><tr><th>Nome</th><th>Nascimento</th><th>Telefone</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($linhas as $linha): ?>
        <tr>
            <td><?= e($linha['nome']) ?></td>
            <td><?= e(date_br($linha['data_nascimento'])) ?></td>
            <td><?= e($linha['telefone'] ?? '-') ?></td>
            <td class="text-end"><a href="<?= e(url('/pacientes/ver.php', ['id' => $linha['id']])) ?>">Abrir</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php
$baseUrl = '/pacientes/index.php';
include __DIR__ . '/../../templates/partials/pagination.php';
require __DIR__ . '/../../includes/layout/footer.php';
