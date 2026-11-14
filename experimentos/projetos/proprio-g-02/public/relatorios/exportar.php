<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Request;

require_role('admin', 'faturamento');

$request = Request::fromArrays($_GET, $_POST);
$controller = app_export_controller();

if ($request->get('formato') === 'csv') {
    $controller->csv($request);
    exit;
}

$resultado = $controller->pdf($request);

if ($resultado['ok']) {
    flash('success', 'Relatório exportado: ' . $resultado['arquivo']);
} else {
    flash('danger', $resultado['erro']);
}

redirect('/relatorios/ver.php', ['tipo' => $request->get('tipo', 'producao')]);
