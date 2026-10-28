<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

session_start();

if ((int) ($_SESSION['customer_id'] ?? 0) === 0) {
    header('Location: /public/login.php');
    exit;
}

$inv = (string) ($_GET['inv'] ?? '');

if ($inv === '') {
    http_response_code(400);
    exit('Nota fiscal não informada.');
}

$path = BASE_PATH . '/storage/invoices/' . $inv . '.pdf';

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="nota-' . basename($inv) . '.pdf"');

readfile($path);
