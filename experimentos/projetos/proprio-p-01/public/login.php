<?php

require __DIR__ . '/../includes/bootstrap.php';

$auth = new Auth($database);
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if ($auth->attempt($email, $_POST['senha'] ?? '')) {
        if (!empty($_POST['lembrar'])) {
            setcookie('lembrar', $auth->rememberToken($_SESSION['atendente']), time() + 2592000, '/', '', true, true);
        }
        redirect('index.php');
    }
    $erro = 'E-mail ou senha incorretos.';
}

page_header('Entrar');
?>
<?php if ($erro !== ''): ?><p class="erro"><?= e($erro) ?></p><?php endif; ?>
<form method="post">
    <label>E-mail <input type="email" name="email"></label>
    <label>Senha <input type="password" name="senha"></label>
    <label><input type="checkbox" name="lembrar" value="1"> Manter conectado</label>
    <button>Entrar</button>
</form>
<?php
page_footer();
