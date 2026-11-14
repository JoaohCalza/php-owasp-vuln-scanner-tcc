<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Request;

require_role('admin', 'medico');

app_exam_controller()->image(Request::fromArrays($_GET));
