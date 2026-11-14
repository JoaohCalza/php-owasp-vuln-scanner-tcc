<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Http\Request;
use Clinica\Infra\Http\Response;

require_login();

$response = new Response();
$medico = filter_input(INPUT_GET, 'medico', FILTER_VALIDATE_INT);
$data = filter_input(INPUT_GET, 'data');

if ($medico === false || $medico === null || $data === null) {
    $response->json(['ok' => false, 'erro' => 'Informe o profissional e a data.'], 422);
    exit;
}

$horarios = app_appointment_controller()->slots(new Request(['medico' => $medico, 'data' => $data]));

$response->json([
    'ok' => true,
    'medico' => $medico,
    'data' => $data,
    'horarios' => $horarios,
]);
