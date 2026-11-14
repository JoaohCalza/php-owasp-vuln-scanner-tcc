<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Request;

$usuario = require_role('admin', 'medico');

$request = Request::fromArrays($_GET);

$pageTitle = 'Prontuário';
require __DIR__ . '/../../includes/layout/header.php';

app_record_controller()->show($request, $usuario);

require __DIR__ . '/../../includes/layout/footer.php';
