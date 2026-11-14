<?php

declare(strict_types=1);

$anoAtual = date('Y');
?>
        </main>
    </div>
</div>
<footer class="mt-auto py-3 bg-light border-top">
    <div class="container-fluid small text-muted d-flex justify-content-between">
        <span>&copy; <?= $anoAtual ?> <?= e(config('name')) ?> · CNES 1234567</span>
        <span>Versão 3.8.2</span>
    </div>
</footer>
<script src="/assets/bootstrap.bundle.min.js"></script>
<script src="/assets/clinica.js"></script>
</body>
</html>
