<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

$adminLogado = require_role('admin');
$admin = app_admin_controller();
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['alternar'])) {
        $admin->toggleUser((int) $_POST['alternar'], ($_POST['ativo'] ?? '') === '1', (int) $adminLogado['id']);
        redirect('/admin/usuarios.php');
    }

    $resultado = $admin->createUser($_POST, (int) $adminLogado['id']);
    if ($resultado['ok']) {
        flash('success', 'Usuário criado.');
        redirect('/admin/usuarios.php');
    }
    $erro = $resultado['erro'];
}

$pageTitle = 'Usuários';
require __DIR__ . '/../../includes/layout/header.php';
?>
<h1 class="h3 mb-3">Usuários do sistema</h1>
<?php if ($erro !== null): ?><div class="alert alert-danger"><?= e($erro) ?></div><?php endif; ?>
<table class="table table-sm mb-4">
    <thead><tr><th>Nome</th><th>Login</th><th>Perfil</th><th>Último acesso</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($admin->users() as $usuario): ?>
        <tr>
            <td><?= e($usuario->name) ?></td>
            <td><?= e($usuario->login) ?></td>
            <td><?= e($usuario->profile) ?></td>
            <td><?= e(date_br($usuario->lastLogin, true)) ?></td>
            <td>
                <form method="post" class="d-inline">
                    <input type="hidden" name="alternar" value="<?= $usuario->id ?>">
                    <input type="hidden" name="ativo" value="<?= $usuario->active ? '0' : '1' ?>">
                    <button class="btn btn-sm btn-outline-secondary"><?= $usuario->active ? 'Desativar' : 'Ativar' ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<h2 class="h5">Novo usuário</h2>
<form method="post" class="row g-2 col-md-8">
    <div class="col-md-6"><?php campo_texto('nome', '', 'Nome'); ?></div>
    <div class="col-md-6"><?php campo_texto('login', '', 'Login'); ?></div>
    <div class="col-md-6"><?php campo_select('perfil', $admin->profiles(), 'recepcao', 'Perfil'); ?></div>
    <div class="col-md-6">
        <label class="form-label" for="senha">Senha inicial</label>
        <input class="form-control" type="password" id="senha" name="senha" autocomplete="new-password">
    </div>
    <div class="col-12"><button class="btn btn-primary">Criar usuário</button></div>
</form>
<?php require __DIR__ . '/../../includes/layout/footer.php';
