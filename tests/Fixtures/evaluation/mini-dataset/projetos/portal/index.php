<?php
require __DIR__ . '/lib/bootstrap.php';

$pagina = $_GET['p'] ?? 'inicio';
include __DIR__ . '/paginas/' . $pagina . '.php';
