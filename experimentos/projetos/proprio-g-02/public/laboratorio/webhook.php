<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$corpo = file_get_contents('php://input');
$payload = json_decode((string) $corpo, true);

if (!is_array($payload)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['ok' => false, 'erro' => 'JSON inválido']);
    exit;
}

$cliente = (string) ($_SERVER['HTTP_X_LAB_CLIENT'] ?? '');

app_lab_controller()->receive($payload, $cliente);
