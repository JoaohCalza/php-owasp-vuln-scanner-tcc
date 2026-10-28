<?php

declare(strict_types=1);

use Loja\Model\Cart;
use Loja\Repository\ProductRepository;
use Loja\Support\Arr;

require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

/** @var ProductRepository $products */
$products = app(ProductRepository::class);

$cart = new Cart($_SESSION['cart'] ?? []);

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'add':
        $cart->add((int) ($_POST['product_id'] ?? 0), (int) ($_POST['quantity'] ?? 1), config('cart.max_quantity', 20));
        flash('success', 'Produto adicionado ao carrinho.');
        break;
    case 'update':
        foreach (($_POST['quantities'] ?? []) as $pid => $qty) {
            $cart->setQuantity((int) $pid, (int) $qty);
        }
        break;
    case 'remove':
        $cart->remove((int) ($_GET['product_id'] ?? 0));
        break;
}

$_SESSION['cart'] = $cart->toArray();

$catalog = [];
foreach (array_keys($cart->items()) as $productId) {
    $product = $products->findBySku((string) $productId);
    if ($product !== null) {
        $catalog[$productId] = $product;
    }
}

$pageTitle = 'Carrinho';
require BASE_PATH . '/includes/header.php';
?>
<section class="cart-page">
    <h1>Seu carrinho</h1>

    <?php if ($cart->isEmpty()): ?>
        <p class="empty">Seu carrinho está vazio.</p>
    <?php else: ?>
        <form method="post" action="/public/cart.php">
            <input type="hidden" name="action" value="update">
            <table class="cart-table">
                <thead><tr><th>Produto</th><th>Qtd.</th><th>Subtotal</th></tr></thead>
                <tbody>
                <?php foreach ($cart->items() as $productId => $quantity): ?>
                    <tr>
                        <td><?= e($catalog[$productId]->name ?? ('#' . $productId)) ?></td>
                        <td><input type="number" name="quantities[<?= (int) $productId ?>]" value="<?= (int) $quantity ?>" min="0"></td>
                        <td><?= e(isset($catalog[$productId]) ? $catalog[$productId]->price()->multiply($quantity)->format() : '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="cart-actions">
                <button type="submit">Atualizar</button>
                <a class="button" href="/public/checkout.php">Finalizar compra</a>
            </div>
        </form>
    <?php endif; ?>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
