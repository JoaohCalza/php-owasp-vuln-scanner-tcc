<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

use Clinica\Infra\Storage\InvoiceStorage;

require_role('admin', 'faturamento');

$arquivo = basename((string) ($_GET['arquivo'] ?? ''));
$guias = new InvoiceStorage((string) config('paths.invoices'));

if ($arquivo === '' || !$guias->output($arquivo)) {
    http_response_code(404);
    echo 'Guia não encontrada.';
}
