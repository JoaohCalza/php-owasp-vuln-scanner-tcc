<?php

declare(strict_types=1);

/**
 * Rodapé comum das páginas públicas.
 */
?>
</main>
<footer class="site-footer">
    <div class="container">
        <p>&copy; <?= date('Y') ?> <?= e(config('app.name')) ?>. Todos os direitos reservados.</p>
        <nav class="footer-nav">
            <a href="/public/page.php?tpl=sobre">Sobre</a>
            <a href="/public/page.php?tpl=trocas">Trocas e devoluções</a>
            <a href="/public/page.php?tpl=privacidade">Privacidade</a>
        </nav>
    </div>
</footer>
</body>
</html>
