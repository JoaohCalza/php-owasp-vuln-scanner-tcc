<?php

declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/auth.php';

require_role('admin');

$painel = $_GET['painel'] ?? 'resumo';

$admin = app_admin_controller();
$usuariosAtivos = $admin->users();
$filaPendente = app_lab_controller()->inbox();
$indicadores = $admin->health();

$pageTitle = 'Administração';
require __DIR__ . '/../../includes/layout/header.php';
require __DIR__ . '/../../includes/admin/layout.php';
require __DIR__ . '/../../includes/layout/footer.php';
