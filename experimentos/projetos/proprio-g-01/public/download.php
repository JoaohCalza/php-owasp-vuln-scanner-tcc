<?php

declare(strict_types=1);

use Loja\Service\FileStorage;

require dirname(__DIR__) . '/includes/bootstrap.php';

session_start();

/** @var FileStorage $storage */
$storage = app(FileStorage::class);

$name = (string) ($_GET['file'] ?? '');

if ($name === '') {
    http_response_code(400);
    exit('Arquivo não informado.');
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($name) . '"');

$storage->deliver($name);
