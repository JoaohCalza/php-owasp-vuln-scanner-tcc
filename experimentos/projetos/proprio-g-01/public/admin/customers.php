<?php

declare(strict_types=1);

use Loja\Database\QueryRunner;
use Loja\Model\Customer;
use Loja\Support\Pagination;

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();
require __DIR__ . '/guard.php';

/** @var QueryRunner $runner */
$runner = app(QueryRunner::class);

$term = trim((string) ($_GET['q'] ?? ''));
$perPage = 20;

$total = (int) $runner->scalar(
    'SELECT COUNT(*) FROM customers WHERE name LIKE :term OR email LIKE :term',
    ['term' => '%' . $term . '%']
);

$pagination = new Pagination($total, $perPage, current_page());

$rows = $runner->select(
    'SELECT * FROM customers WHERE name LIKE :term OR email LIKE :term ORDER BY created_at DESC LIMIT :limit OFFSET :offset',
    ['term' => '%' . $term . '%', 'limit' => $perPage, 'offset' => $pagination->offset()]
);
$customers = array_map([Customer::class, 'fromRow'], $rows);

$pageTitle = 'Clientes';
require BASE_PATH . '/includes/header.php';
?>
<section class="admin-customers">
    <h1>Clientes</h1>

    <form method="get" class="filter-bar">
        <input type="text" name="q" value="<?= e($term) ?>" placeholder="Nome ou e-mail">
        <button type="submit">Buscar</button>
    </form>

    <table class="customers-table">
        <thead><tr><th>Nome</th><th>E-mail</th><th>Telefone</th><th>Desde</th></tr></thead>
        <tbody>
        <?php foreach ($customers as $customer): ?>
            <tr>
                <td><?= e($customer->name) ?></td>
                <td><?= e($customer->email) ?></td>
                <td><?= e($customer->phone ?? '—') ?></td>
                <td><?= e(format_date($customer->createdAt)) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <nav class="pagination">
        <?php foreach ($pagination->window() as $page): ?>
            <a href="?q=<?= e($term) ?>&amp;pagina=<?= $page ?>" class="<?= $page === $pagination->current() ? 'active' : '' ?>"><?= $page ?></a>
        <?php endforeach; ?>
    </nav>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
