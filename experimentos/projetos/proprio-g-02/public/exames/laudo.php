<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Request;

require_role('admin', 'medico');

$request = Request::fromArrays($_GET);

app_audit()->log((int) current_user()['id'], 'baixar_laudo', 'exame', $request->int('exame'), []);

app_exam_controller()->download($request);
