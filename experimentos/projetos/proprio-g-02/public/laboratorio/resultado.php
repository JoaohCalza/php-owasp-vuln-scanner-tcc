<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Request;

require_login();

$request = Request::fromArrays($_GET);

$pageTitle = 'Consulta de protocolo';
require __DIR__ . '/../../includes/layout/header.php';
?>
<h1 class="h3 mb-3">Consulta de protocolo do laboratório</h1>
<form method="get" class="d-flex gap-2 mb-4 col-md-6">
    <input class="form-control" name="protocolo" placeholder="Ex.: LC-2026-000123" value="<?= e($request->get('protocolo')) ?>">
    <button class="btn btn-primary">Consultar</button>
</form>
<?php
if ($request->has('protocolo')) {
    app_lab_controller()->status($request);
}

require __DIR__ . '/../../includes/layout/footer.php';
