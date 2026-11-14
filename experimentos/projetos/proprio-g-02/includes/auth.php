<?php

declare(strict_types=1);

function require_login(): array
{
    $user = current_user();

    if ($user === null) {
        flash('warning', 'Sua sessão expirou. Entre novamente.');
        redirect('/login.php');
    }

    $idleLimit = 60 * 30;
    if (isset($_SESSION['last_seen']) && time() - (int) $_SESSION['last_seen'] > $idleLimit) {
        session_unset();
        flash('warning', 'Sessão encerrada por inatividade.');
        redirect('/login.php');
    }

    $_SESSION['last_seen'] = time();

    return $user;
}

function require_role(string ...$roles): array
{
    $user = require_login();

    if (!in_array($user['perfil'], $roles, true)) {
        http_response_code(403);
        echo '<h1>Acesso negado</h1><p>Seu perfil não permite acessar esta área.</p>';
        exit;
    }

    return $user;
}

function user_can(string $permission): bool
{
    $user = current_user();
    if ($user === null) {
        return false;
    }

    $matrix = [
        'admin' => ['*'],
        'medico' => ['prontuario.ver', 'prontuario.editar', 'agenda.ver', 'exames.ver', 'exames.laudar'],
        'recepcao' => ['agenda.ver', 'agenda.editar', 'pacientes.ver', 'pacientes.editar', 'convenios.ver'],
        'faturamento' => ['faturamento.ver', 'faturamento.editar', 'convenios.ver', 'relatorios.ver'],
    ];

    $granted = $matrix[$user['perfil']] ?? [];

    return in_array('*', $granted, true) || in_array($permission, $granted, true);
}
