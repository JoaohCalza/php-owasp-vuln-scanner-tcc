<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();
require __DIR__ . '/guard.php';

// O módulo de relatórios usa a conexão mysqli legada.
require BASE_PATH . '/includes/legacy_db.php';

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

$sql = "SELECT DATE(created_at) AS dia, COUNT(*) AS pedidos, SUM(subtotal_cents) AS receita
        FROM orders
        WHERE created_at BETWEEN '$from' AND '$to'
        GROUP BY DATE(created_at)
        ORDER BY dia ASC";

$result = mysqli_query($legacyLink, $sql);

$rows = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
}

$pageTitle = 'Relatórios';
require BASE_PATH . '/includes/header.php';
?>
<section class="admin-reports">
    <h1>Relatório de vendas</h1>

    <form method="get" class="filter-bar">
        <label>De <input type="date" name="from" value="<?= e($from) ?>"></label>
        <label>Até <input type="date" name="to" value="<?= e($to) ?>"></label>
        <button type="submit">Gerar</button>
    </form>

    <table class="report-table">
        <thead><tr><th>Dia</th><th>Pedidos</th><th>Receita</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= e(format_date((string) $row['dia'])) ?></td>
                <td><?= (int) $row['pedidos'] ?></td>
                <td>R$ <?= e(number_format(((int) $row['receita']) / 100, 2, ',', '.')) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
