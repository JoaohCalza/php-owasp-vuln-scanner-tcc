<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Painel';
$usuarioAtual = current_user();
$flashes = take_flashes();
?>
<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= e(config('name')) ?></title>
    <link rel="stylesheet" href="/assets/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/clinica.css">
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark bg-teal">
    <div class="container-fluid">
        <a class="navbar-brand" href="/index.php"><?= e(config('name')) ?></a>
        <?php if ($usuarioAtual !== null): ?>
            <span class="navbar-text text-white-50 me-3">
                <?= e($usuarioAtual['nome']) ?> (<?= e($usuarioAtual['perfil']) ?>)
            </span>
            <a class="btn btn-sm btn-outline-light" href="/logout.php">Sair</a>
        <?php endif; ?>
    </div>
</nav>
<div class="container-fluid">
    <div class="row">
        <?php if ($usuarioAtual !== null): ?>
            <aside class="col-md-2 bg-light sidebar py-3">
                <?php require __DIR__ . '/menu.php'; ?>
            </aside>
        <?php endif; ?>
        <main class="col py-4">
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endforeach; ?>
