<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

// Nome do bloco institucional escolhido pelo menu (sobre, trocas, privacidade...).
$tpl = $_GET['tpl'] ?? 'sobre';

$pageTitle = 'Institucional';
require BASE_PATH . '/includes/header.php';

require BASE_PATH . '/includes/render_page.php';

require BASE_PATH . '/includes/footer.php';
