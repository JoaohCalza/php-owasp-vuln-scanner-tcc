<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

require_login();

$layouts = [
    'a4' => 'imprimir_a4.php',
    'termica' => 'imprimir_termica.php',
];

$dia = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($_GET['data'] ?? '')) ?: new DateTimeImmutable('today');
$dia = $dia->format('Y-m-d');
$agendamentos = app_schedule_service()->dayAgenda($dia, 0, '');
$layout = $layouts[$_GET['formato'] ?? 'a4'] ?? 'imprimir_a4.php';
?>
<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <title>Agenda <?= e(date_br($dia)) ?></title>
    <link rel="stylesheet" href="/assets/impressao.css">
</head>
<body onload="window.print()">
<?php include __DIR__ . '/../../templates/agenda/' . $layout; ?>
</body>
</html>
