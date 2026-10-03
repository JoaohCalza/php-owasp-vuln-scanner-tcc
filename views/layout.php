<?php
/*
 * Estrutura HTML comum a todas as páginas (cabeçalho, menu, CSS).
 * Cada página é renderizada dentro de $content.
 */
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($title ?? 'Analisador PHP', ENT_QUOTES) ?> · Analisador de Segurança PHP</title>
    <!-- TODO: CSS framework a definir (Bootstrap / Tailwind / Pico) -->
</head>
<body>
    <header>
        <h1>Analisador de Segurança PHP</h1>
        <nav>
            <a href="/">Nova análise</a>
            <a href="/analises">Histórico</a>
        </nav>
    </header>
    <main>
        <?= $content ?>
    </main>
</body>
</html>
