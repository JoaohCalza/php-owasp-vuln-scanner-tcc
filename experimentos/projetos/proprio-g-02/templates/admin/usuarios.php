<?php

declare(strict_types=1);
?>
<table class="table table-sm align-middle">
    <thead>
    <tr><th>Nome</th><th>Login</th><th>Perfil</th><th>Último acesso</th><th>Situação</th></tr>
    </thead>
    <tbody>
    <?php foreach ($usuariosAtivos as $usuario): ?>
        <tr>
            <td><?= e($usuario->name) ?></td>
            <td><code><?= e($usuario->login) ?></code></td>
            <td><?= e(ucfirst($usuario->profile)) ?></td>
            <td><?= e(date_br($usuario->lastLogin, true)) ?></td>
            <td><?= $usuario->active ? '<span class="badge bg-success">Ativo</span>' : '<span class="badge bg-secondary">Inativo</span>' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<a class="btn btn-sm btn-primary" href="/admin/usuarios.php">Gerenciar usuários</a>
