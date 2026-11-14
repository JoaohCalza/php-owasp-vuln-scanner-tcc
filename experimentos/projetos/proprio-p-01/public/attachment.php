<?php

require __DIR__ . '/../includes/bootstrap.php';

$store = new AttachmentStore($config['anexos_dir']);
$file = $_GET['arquivo'] ?? '';

if ($file === '') {
    http_response_code(400);
    exit('Arquivo não informado.');
}

if (isset($_GET['previa'])) {
    header('Content-Type: text/plain; charset=utf-8');
    echo $store->preview($file);
    exit;
}

$store->send($file);
