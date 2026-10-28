<?php

declare(strict_types=1);

use Loja\Database\QueryRunner;

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();

/** @var QueryRunner $runner */
$runner = app(QueryRunner::class);

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = (string) ($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    $admin = $runner->selectOne('SELECT * FROM admins WHERE email = :email LIMIT 1', ['email' => $email]);

    if ($admin !== null && password_verify($password, (string) $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        header('Location: /public/admin/dashboard.php');
        exit;
    }

    $error = 'Credenciais administrativas inválidas.';
}

$pageTitle = 'Administração';
require BASE_PATH . '/includes/header.php';
?>
<section class="admin-login">
    <h1>Área administrativa</h1>
    <?php if ($error !== null): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post" action="/public/admin/login.php" class="login-form">
        <label>E-mail <input type="email" name="email"></label>
        <label>Senha <input type="password" name="password"></label>
        <button type="submit">Entrar</button>
    </form>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
