<?php

declare(strict_types=1);

use Loja\Service\BackupService;
use Loja\Service\Calculator;
use Loja\Service\NetworkTool;

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();
require __DIR__ . '/guard.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$output = null;

if ($action === 'backup') {
    $label = (string) ($_POST['rotulo'] ?? '');
    $path = app(BackupService::class)->create($label);
    $output = 'Backup gerado em: ' . $path;
}

if ($action === 'ping') {
    $host = (string) ($_GET['host'] ?? '');
    $output = app(NetworkTool::class)->ping($host);
}

if ($action === 'formula') {
    $formula = (string) ($_POST['formula'] ?? '');
    $preview = app(Calculator::class)->evaluate($formula, 100.0);
    $output = 'Preço de exemplo (custo 100): ' . number_format($preview, 2, ',', '.');
}

$pageTitle = 'Ferramentas';
require BASE_PATH . '/includes/header.php';
?>
<section class="admin-tools">
    <h1>Ferramentas de manutenção</h1>

    <?php if ($output !== null): ?>
        <pre class="tool-output"><?= e($output) ?></pre>
    <?php endif; ?>

    <div class="tool-grid">
        <form method="post" class="tool-card">
            <h2>Gerar backup</h2>
            <input type="hidden" name="action" value="backup">
            <label>Rótulo do pacote <input type="text" name="rotulo" placeholder="backup-2026-10"></label>
            <button type="submit">Gerar</button>
        </form>

        <form method="get" class="tool-card">
            <h2>Diagnóstico de rede</h2>
            <input type="hidden" name="action" value="ping">
            <label>Host <input type="text" name="host" placeholder="api.gateway-exemplo.com"></label>
            <button type="submit">Testar</button>
        </form>

        <form method="post" class="tool-card">
            <h2>Simular fórmula de preço</h2>
            <input type="hidden" name="action" value="formula">
            <label>Fórmula <input type="text" name="formula" placeholder="$custo * 1.3"></label>
            <button type="submit">Calcular</button>
        </form>
    </div>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
