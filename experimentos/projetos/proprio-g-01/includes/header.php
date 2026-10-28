<?php

declare(strict_types=1);

/**
 * Cabeçalho comum das páginas públicas. Espera a variável $pageTitle definida pela página.
 */

$pageTitle = $pageTitle ?? config('app.name');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> — <?= e(config('app.name')) ?></title>
    <link rel="stylesheet" href="<?= e(asset('assets/app.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container">
        <a class="brand" href="/public/index.php"><?= e(config('app.name')) ?></a>
        <form class="search" method="get" action="/public/search.php">
            <input type="text" name="q" placeholder="Buscar produtos…" value="<?= e($_GET['q'] ?? '') ?>">
            <button type="submit">Buscar</button>
        </form>
        <nav class="main-nav">
            <a href="/public/index.php">Início</a>
            <a href="/public/cart.php">Carrinho</a>
            <a href="/public/account.php">Minha conta</a>
        </nav>
    </div>
</header>
<main class="container">
<?php foreach (take_flash() as $message): ?>
    <div class="alert alert-<?= e($message['type']) ?>"><?= e($message['message']) ?></div>
<?php endforeach; ?>
