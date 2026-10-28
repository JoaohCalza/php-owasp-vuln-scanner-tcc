<?php

declare(strict_types=1);

use Loja\Repository\CustomerRepository;

require dirname(__DIR__) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

/** @var CustomerRepository $customers */
$customers = app(CustomerRepository::class);

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = (string) ($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    $customer = $customers->findByEmail($email);

    if ($customer !== null && password_verify($password, $customer->passwordHash)) {
        $_SESSION['customer_id'] = $customer->id;
        header('Location: /public/account.php');
        exit;
    }

    $error = 'E-mail ou senha inválidos.';
}

$pageTitle = 'Entrar';
require BASE_PATH . '/includes/header.php';
?>
<section class="login-page">
    <h1>Entrar</h1>
    <?php if ($error !== null): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="/public/login.php" class="login-form">
        <label>E-mail <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>"></label>
        <label>Senha <input type="password" name="password"></label>
        <button type="submit">Entrar</button>
    </form>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
