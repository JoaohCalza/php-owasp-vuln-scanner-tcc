<?php

declare(strict_types=1);

use Loja\Model\Cart;
use Loja\Repository\ProductRepository;
use Loja\Service\CheckoutService;
use Loja\Support\Money;
use Loja\Support\Validator;

require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

/** @var ProductRepository $products */
$products = app(ProductRepository::class);
/** @var CheckoutService $checkout */
$checkout = app(CheckoutService::class);

$cart = new Cart($_SESSION['cart'] ?? []);
$errors = [];
$done = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$cart->isEmpty()) {
    $validator = new Validator($_POST);
    $validator->required('name', 'nome')
        ->required('email', 'e-mail')
        ->email('email', 'e-mail')
        ->required('password', 'senha')
        ->minLength('password', 8, 'senha')
        ->cpf('document', 'CPF');

    if ($validator->passes()) {
        $catalog = [];
        foreach (array_keys($cart->items()) as $pid) {
            $product = $products->findBySku((string) $pid);
            if ($product !== null) {
                $catalog[$pid] = $product;
            }
        }

        $customerId = $checkout->register([
            'name' => $_POST['name'],
            'email' => $_POST['email'],
            'document' => $_POST['document'] ?? '',
            'password' => $_POST['password'],
            'phone' => $_POST['phone'] ?? '',
        ]);

        $shipping = Money::fromReais((float) ($_POST['shipping'] ?? 0));
        $orderId = $checkout->placeOrder($customerId, $cart, $catalog, $shipping);

        $cart->clear();
        $_SESSION['cart'] = [];
        $done = $orderId;
    } else {
        $errors = $validator->errors();
    }
}

$pageTitle = 'Finalizar compra';
require BASE_PATH . '/includes/header.php';
?>
<section class="checkout-page">
    <h1>Finalizar compra</h1>

    <?php if ($done !== null): ?>
        <div class="alert alert-success">Pedido #<?= (int) $done ?> registrado com sucesso!</div>
    <?php elseif ($cart->isEmpty()): ?>
        <p class="empty">Seu carrinho está vazio.</p>
    <?php else: ?>
        <?php foreach ($errors as $fieldErrors): ?>
            <div class="alert alert-danger"><?= e($fieldErrors[0]) ?></div>
        <?php endforeach; ?>
        <form method="post" action="/public/checkout.php" class="checkout-form">
            <label>Nome <input type="text" name="name" value="<?= e($_POST['name'] ?? '') ?>"></label>
            <label>E-mail <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>"></label>
            <label>CPF <input type="text" name="document" value="<?= e($_POST['document'] ?? '') ?>"></label>
            <label>Telefone <input type="text" name="phone" value="<?= e($_POST['phone'] ?? '') ?>"></label>
            <label>Senha <input type="password" name="password"></label>
            <button type="submit">Pagar</button>
        </form>
    <?php endif; ?>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
