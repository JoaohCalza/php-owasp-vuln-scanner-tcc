<?php
$extensoes = ['pdo_mysql', 'openssl', 'mbstring', 'intl', 'fileinfo'];
$pastas = $config['caminhos'];
?>
<div class="row g-4">
    <div class="col-lg-6">
        <h2 class="h6">Ambiente</h2>
        <table class="table table-sm">
            <tr><th>Versão do PHP</th><td><?= e(PHP_VERSION) ?></td></tr>
            <tr><th>Servidor</th><td><?= e(php_uname('n')) ?></td></tr>
            <tr><th>Fuso horário</th><td><?= e(date_default_timezone_get()) ?></td></tr>
            <tr><th>Limite de upload</th><td><?= e((string) ini_get('upload_max_filesize')) ?></td></tr>
            <?php foreach ($extensoes as $extensao): ?>
                <tr>
                    <th>Extensão <?= e($extensao) ?></th>
                    <td><?= extension_loaded($extensao) ? '<span class="text-success">carregada</span>' : '<span class="text-danger">ausente</span>' ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <h2 class="h6 mt-4">Pastas de armazenamento</h2>
        <ul class="list-unstyled small">
            <?php foreach ($pastas as $nome => $caminho): ?>
                <li>
                    <?= is_dir($caminho) && is_writable($caminho) ? '✔' : '✖' ?>
                    <strong><?= e($nome) ?></strong> <code><?= e($caminho) ?></code>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="col-lg-6">
        <h2 class="h6">Conexão com o diário de classe antigo</h2>
        <form method="post" action="secretaria.php?aba=sistema" class="input-group mb-3">
            <input type="hidden" name="acao" value="diagnostico">
            <input class="form-control" name="host" value="<?= e($config['legado']['host']) ?>">
            <button class="btn btn-outline-secondary">Testar</button>
        </form>
        <?php if ($diagnostico !== null): ?>
            <div class="alert <?= $diagnostico['codigo'] === 0 ? 'alert-success' : 'alert-warning' ?> small">
                Resultado para <strong><?= e($diagnostico['host']) ?></strong>
                <pre class="mb-0 mt-2"><?= e(implode("\n", $diagnostico['saida'])) ?></pre>
            </div>
        <?php endif; ?>
    </div>
</div>
