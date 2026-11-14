<?php

require __DIR__ . '/../includes/bootstrap.php';

$repo = new TicketRepository($database);
$tickets = $repo->latest($config['itens_por_pagina']);
$aviso = $_GET['aviso'] ?? '';

page_header('Chamados recentes');

if ($aviso !== '') {
    echo '<div class="aviso">' . strip_tags($aviso) . '</div>';
}
if (($flash = take_flash()) !== null) {
    echo '<div class="flash">' . e($flash) . '</div>';
}

echo '<table><tr><th>#</th><th>Título</th><th>Status</th><th>Aberto em</th></tr>';
foreach ($tickets as $t) {
    $link = sprintf('<a href="ticket.php?id=%d">%d</a>', $t['id'], $t['id']);
    echo '<tr><td>' . $link . '</td><td>' . e($t['titulo']) . '</td><td>' . e($t['status']) . '</td>'
        . '<td>' . format_date($t['criado_em']) . '</td></tr>';
}
echo '</table>';

page_footer();
