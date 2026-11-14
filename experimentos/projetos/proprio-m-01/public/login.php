<?php

use Escola\Repository\UserRepository;
use Escola\Service\AuthService;

require __DIR__ . '/../includes/bootstrap.php';

if ($currentUser !== null) {
    redirect('index.php');
}

$login = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = post_string('login', 60);
    $auth = new AuthService(new UserRepository($database));
    $user = $auth->attempt($login, (string) ($_POST['senha'] ?? ''));
    if ($user !== null) {
        $_SESSION['usuario'] = $user;
        flash_set('success', 'Bem-vindo(a), ' . $user['nome'] . '!');
        redirect('index.php');
    }
    redirect('login.php?erro=' . urlencode('Login ou senha inválidos.'));
}

$erro = $_GET['erro'] ?? '';

page_header('Acesso ao sistema');

if ($erro !== '') {
    alert('danger', $erro);
}
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <form method="post" action="login.php" autocomplete="off">
                    <div class="mb-3">
                        <label class="form-label" for="login">Usuário</label>
                        <input class="form-control" type="text" id="login" name="login" value="<?= e($login) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="senha">Senha</label>
                        <input class="form-control" type="password" id="senha" name="senha" required>
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Entrar</button>
                </form>
            </div>
        </div>
        <p class="text-muted small text-center mt-3">
            Esqueceu a senha? Procure a secretaria da escola com um documento com foto.
        </p>
    </div>
</div>
<?php
page_footer();
