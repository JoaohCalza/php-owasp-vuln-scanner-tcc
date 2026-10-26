<?php
/*
 * Estrutura HTML comum a todas as páginas: cabeçalho com menu e troca de tema, conteúdo ($content) e rodapé.
 * Tema escuro por padrão; a escolha do usuário fica no localStorage.
 */

use App\View;

/** @var string $title */
/** @var string $content */

$current = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/') ?: '/';
?>
<!doctype html>
<html lang="pt-BR" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= View::e($title ?? 'Analisador') ?> · Analisador de Segurança PHP</title>
    <script>
        // Aplica o tema antes de desenhar a página (evita piscar)
        try {
            document.documentElement.dataset.bsTheme = localStorage.getItem('tema') || 'dark';
        } catch (e) {}
    </script>
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
    <nav class="app-nav">
        <div class="app-container d-flex align-items-center gap-3">
            <a class="brand" href="/">
                <span class="brand-mark"><i class="bi bi-shield-lock"></i></span>
                <span class="brand-text">
                    <strong>Analisador de Segurança PHP</strong>
                    <small>OWASP Top 10:2025 · análise estática</small>
                </span>
            </a>
            <div class="ms-auto d-flex align-items-center gap-1">
                <a class="nav-pill <?= $current === '/' ? 'active' : '' ?>" href="/">
                    <i class="bi bi-cloud-arrow-up"></i><span class="d-none d-sm-inline">Nova análise</span>
                </a>
                <a class="nav-pill <?= str_starts_with($current, '/analises') ? 'active' : '' ?>" href="/analises">
                    <i class="bi bi-clock-history"></i><span class="d-none d-sm-inline">Histórico</span>
                </a>
                <button class="nav-pill theme-toggle" type="button" data-theme-toggle
                        aria-label="Alternar tema claro/escuro" title="Alternar tema claro/escuro">
                    <i class="bi bi-sun theme-icon-light"></i>
                    <i class="bi bi-moon-stars theme-icon-dark"></i>
                </button>
            </div>
        </div>
    </nav>

    <main class="app-container py-4 py-lg-5">
        <?= $content ?>
    </main>

    <footer class="app-footer">
        <div class="app-container d-flex flex-column flex-md-row gap-1 justify-content-between">
            <span>Trabalho de Conclusão de Curso · Ciência da Computação · Universidade de Passo Fundo</span>
            <span>João Henrique Calza · Orientador: Prof. Carlos A. L. Schaeffer</span>
        </div>
    </footer>

    <script src="/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
    <script src="/assets/js/app.js"></script>
</body>
</html>
