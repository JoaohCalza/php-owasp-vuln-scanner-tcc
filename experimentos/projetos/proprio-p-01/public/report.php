<?php

require __DIR__ . '/../includes/bootstrap.php';

$view = $_GET['visao'] ?? 'resumo';
$repo = new TicketRepository($database);
$viewData = ['tickets' => $repo->latest(100)];

page_header('Relatório de chamados');
require __DIR__ . '/../includes/render.php';
page_footer();
