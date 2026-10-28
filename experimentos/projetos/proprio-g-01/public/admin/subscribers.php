<?php

declare(strict_types=1);

use Loja\Database\QueryRunner;
use Loja\Model\Subscriber;
use Loja\Support\Csv;

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();
require __DIR__ . '/guard.php';

/** @var QueryRunner $runner */
$runner = app(QueryRunner::class);

if (($_GET['export'] ?? '') === 'csv') {
    $rows = $runner->select('SELECT email, confirmed, created_at FROM subscribers ORDER BY created_at DESC');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="assinantes.csv"');
    echo Csv::fromRows($rows, ['email', 'confirmed', 'created_at']);
    exit;
}

$rows = $runner->select('SELECT * FROM subscribers ORDER BY created_at DESC LIMIT 200');
$subscribers = array_map([Subscriber::class, 'fromRow'], $rows);

$pageTitle = 'Assinantes';
require BASE_PATH . '/includes/header.php';
?>
<section class="admin-subscribers">
    <h1>Assinantes da newsletter</h1>
    <p><a class="button" href="?export=csv">Exportar CSV</a></p>

    <table class="subscribers-table">
        <thead><tr><th>E-mail</th><th>Confirmado</th><th>Desde</th></tr></thead>
        <tbody>
        <?php foreach ($subscribers as $subscriber): ?>
            <tr>
                <td><?= e($subscriber->maskedEmail()) ?></td>
                <td><?= $subscriber->confirmed ? 'Sim' : 'Não' ?></td>
                <td><?= e(format_date($subscriber->createdAt)) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
