<?php

if ($currentUser === null) {
    flash_set('warning', 'Faça login para continuar.');
    redirect('login.php');
}

$allowedProfiles = $allowedProfiles ?? ['secretaria', 'coordenacao', 'professor'];

if (!in_array($currentUser['perfil'] ?? '', $allowedProfiles, true)) {
    http_response_code(403);
    page_header('Acesso negado');
    alert('danger', 'Seu perfil não tem permissão para acessar esta página.');
    page_footer();
    exit;
}
