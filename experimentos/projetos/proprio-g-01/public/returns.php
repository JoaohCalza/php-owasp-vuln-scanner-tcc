<?php

declare(strict_types=1);

use Loja\Repository\OrderRepository;
use Loja\Repository\ReturnRepository;

require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

$customerId = (int) ($_SESSION['customer_id'] ?? 0);

if ($customerId === 0) {
    header('Location: /public/login.php');
    exit;
}

/** @var ReturnRepository $returns */
$returns = app(ReturnRepository::class);
/** @var OrderRepository $orders */
$orders = app(OrderRepository::class);

$kinds = ['troca' => 'Troca', 'devolucao' => 'Devolução'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $kind = array_key_exists((string) ($_POST['kind'] ?? ''), $kinds) ? (string) $_POST['kind'] : 'troca';
    $reason = trim((string) ($_POST['reason'] ?? ''));

    $order = $orders->findById($orderId);

    if ($order !== null && $order->customerId === $customerId && !$returns->existsForOrder($orderId)) {
        $returns->insert([
            'order_id' => $orderId,
            'customer_id' => $customerId,
            'reason' => $reason,
            'kind' => $kind,
            'status' => 'aberta',
        ]);
        flash('success', 'Solicitação registrada. Acompanhe o status por aqui.');
    } else {
        flash('danger', 'Não foi possível abrir a solicitação para esse pedido.');
    }

    header('Location: /public/returns.php');
    exit;
}

$history = $returns->byCustomer($customerId);

$pageTitle = 'Trocas e devoluções';
require BASE_PATH . '/includes/header.php';
?>
<section class="returns-page">
    <h1>Trocas e devoluções</h1>

    <h2>Minhas solicitações</h2>
    <?php if ($history === []): ?>
        <p class="empty">Você ainda não abriu solicitações.</p>
    <?php else: ?>
        <table class="returns-table">
            <thead><tr><th>Pedido</th><th>Tipo</th><th>Status</th><th>Aberta em</th></tr></thead>
            <tbody>
            <?php foreach ($history as $row): ?>
                <tr>
                    <td>#<?= (int) $row['order_id'] ?></td>
                    <td><?= e($kinds[$row['kind']] ?? (string) $row['kind']) ?></td>
                    <td><?= e((string) $row['status']) ?></td>
                    <td><?= e(format_date((string) $row['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h2>Abrir nova solicitação</h2>
    <form method="post" class="returns-form">
        <label>Número do pedido <input type="number" name="order_id" min="1"></label>
        <label>Tipo
            <select name="kind">
            <?php foreach ($kinds as $value => $label): ?>
                <option value="<?= e($value) ?>"><?= e($label) ?></option>
            <?php endforeach; ?>
            </select>
        </label>
        <label>Motivo <textarea name="reason" rows="4"></textarea></label>
        <button type="submit">Enviar</button>
    </form>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
