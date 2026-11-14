<?php

use Escola\Service\BackupService;
use Escola\Support\Filesystem;
use Escola\Support\Shell;

$allowedProfiles = ['secretaria'];

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/guard.php';

$backupDir = getenv('BACKUP_DIR') ?: $config['caminhos']['backups'];
$backups = new BackupService(new Shell($backupDir), $backupDir, $config['caminhos']['dados']);
$files = new Filesystem();

$aba = $_GET['aba'] ?? 'backup';
$painel = match ($aba) {
    'sistema' => 'sistema.php',
    default => 'backup.php',
};

$resultado = null;
$diagnostico = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'backup') {
        $rotulo = trim($_POST['rotulo'] ?? '');
        $resultado = $backups->create($rotulo);
        if ($resultado['codigo'] === 0) {
            flash_set('success', 'Cópia de segurança gerada: ' . $resultado['arquivo']);
        } else {
            flash_set('danger', 'A cópia de segurança falhou (código ' . $resultado['codigo'] . ').');
        }
        redirect('secretaria.php?aba=backup');
    }

    if ($acao === 'diagnostico') {
        $host = (string) ($_POST['host'] ?? $config['legado']['host']);
        $saida = [];
        $codigo = 0;
        exec('ping -c 2 -W 2 ' . escapeshellarg($host) . ' 2>&1', $saida, $codigo);
        $diagnostico = ['host' => $host, 'codigo' => $codigo, 'saida' => $saida];
    }
}

$abas = ['backup' => 'Cópias de segurança', 'sistema' => 'Sistema'];

page_header('Painel da secretaria', 'secretaria.php');
?>
<ul class="nav nav-pills mb-4">
    <?php foreach ($abas as $chave => $rotulo): ?>
        <li class="nav-item">
            <a class="nav-link<?= $chave === $aba ? ' active' : '' ?>" href="?aba=<?= e($chave) ?>"><?= e($rotulo) ?></a>
        </li>
    <?php endforeach; ?>
</ul>
<?php
include __DIR__ . '/../templates/secretaria/' . $painel;
page_footer();
