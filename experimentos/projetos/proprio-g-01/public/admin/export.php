<?php

declare(strict_types=1);

use Loja\Database\QueryRunner;
use Loja\Support\Csv;

require dirname(__DIR__, 2) . '/includes/bootstrap.php';

session_start();
require __DIR__ . '/guard.php';

/** @var QueryRunner $runner */
$runner = app(QueryRunner::class);

$from = (string) ($_GET['from'] ?? date('Y-m-01'));
$to = (string) ($_GET['to'] ?? date('Y-m-d'));

$rows = $runner->select(
    'SELECT reference, customer_id, status, subtotal_cents, shipping_cents, created_at
     FROM orders
     WHERE created_at BETWEEN :from AND :to
     ORDER BY created_at ASC',
    ['from' => $from, 'to' => $to]
);

$formatted = array_map(static function (array $row): array {
    $row['subtotal_cents'] = number_format(((int) $row['subtotal_cents']) / 100, 2, ',', '.');
    $row['shipping_cents'] = number_format(((int) $row['shipping_cents']) / 100, 2, ',', '.');

    return $row;
}, $rows);

$csv = Csv::fromRows(
    $formatted,
    ['reference', 'customer_id', 'status', 'subtotal_cents', 'shipping_cents', 'created_at']
);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="pedidos.csv"');

echo $csv;
