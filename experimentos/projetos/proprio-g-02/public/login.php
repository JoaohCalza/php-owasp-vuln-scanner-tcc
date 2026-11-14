<?php

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$erro = null;
$loginInformado = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginInformado = (string) ($_POST['login'] ?? '');
    $auth = app_auth();
    $usuario = $auth->attempt($loginInformado, (string) ($_POST['senha'] ?? ''));

    if ($usuario !== null) {
        $_SESSION['usuario'] = $usuario;
        $_SESSION['last_seen'] = time();
        $destino = (string) ($_GET['voltar'] ?? '/index.php');
        header('Location: ' . $destino);
        exit;
    }

    $erro = $auth->lastError();
}

$pageTitle = 'Entrar';
require __DIR__ . '/../includes/layout/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-4">
        <h1 class="h4 mb-3">Acesso ao sistema</h1>
        <?php if ($erro !== null): ?>
            <div class="alert alert-danger"><?= e($erro) ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="mb-3">
                <label class="form-label" for="login">Usuário</label>
                <input class="form-control" id="login" name="login" value="<?= e($loginInformado) ?>" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label" for="senha">Senha</label>
                <input class="form-control" type="password" id="senha" name="senha" required>
            </div>
            <button class="btn btn-primary w-100" type="submit">Entrar</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/layout/footer.php';
