<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

$pageTitle = 'Módulos';
require BASE_PATH . '/includes/header.php';

chdir(BASE_PATH . '/templates/widgets');

// Carrega o widget da coluna lateral indicado na query string.
$module = $_GET['m'] ?? 'promocoes';

echo '<aside class="sidebar-widget">';
include basename($module) . '.php';
echo '</aside>';

require BASE_PATH . '/includes/footer.php';
