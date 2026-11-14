<?php

function nav_items(?array $user): array
{
    if ($user === null) {
        return [];
    }
    $items = [
        'index.php' => 'Painel',
        'alunos.php' => 'Alunos',
        'turmas.php' => 'Turmas',
        'notas.php' => 'Notas',
        'frequencia.php' => 'Frequência',
        'calendario.php' => 'Calendário',
    ];
    if (in_array($user['perfil'], ['secretaria', 'coordenacao'], true)) {
        $items['matriculas.php'] = 'Matrículas';
        $items['documentos.php'] = 'Documentos';
        $items['relatorios.php'] = 'Relatórios';
    }
    if ($user['perfil'] === 'secretaria') {
        $items['secretaria.php'] = 'Secretaria';
    }
    return $items;
}

function page_header(string $title, string $active = ''): void
{
    global $config, $currentUser;
    $schoolName = $config['nome'] ?? 'Escola';
    ?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= e($schoolName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/escola.css')) ?>">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php"><?= e($config['sigla'] ?? 'Escola') ?></a>
        <ul class="navbar-nav me-auto">
            <?php foreach (nav_items($currentUser) as $href => $label): ?>
                <li class="nav-item">
                    <a class="nav-link<?= $href === $active ? ' active' : '' ?>" href="<?= e($href) ?>"><?= e($label) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($currentUser !== null): ?>
            <span class="navbar-text me-3"><?= e($currentUser['nome']) ?></span>
            <a class="btn btn-sm btn-outline-light" href="logout.php">Sair</a>
        <?php endif; ?>
    </div>
</nav>
<main class="container">
    <h1 class="h3 mb-3"><?= e($title) ?></h1>
    <?php
    flash_render();
}

function page_footer(): void
{
    global $config;
    ?>
</main>
<footer class="container text-muted small py-4 border-top mt-5">
    <?= e($config['nome'] ?? '') ?> · Ano letivo <?= (int) ($config['ano_letivo'] ?? date('Y')) ?>
</footer>
<script src="<?= e(asset('js/bootstrap.bundle.min.js')) ?>"></script>
</body>
</html>
    <?php
}
