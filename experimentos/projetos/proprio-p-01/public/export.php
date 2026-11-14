<?php

require __DIR__ . '/../includes/bootstrap.php';

$repo = new TicketRepository($database);
$formatter = new Formatter();

$rows = $formatter->sortBy($repo->latest(500), $_GET['ordem'] ?? 'id');
$transform = $_GET['transformar'] ?? 'trim';
$titles = $formatter->columns($rows, $transform);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="chamados.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['id', 'titulo', 'status']);
foreach ($rows as $i => $row) {
    fputcsv($out, [$row['id'], $titles[$i], $row['status']]);
}
fclose($out);
