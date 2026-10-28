<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require BASE_PATH . '/includes/functions.php';

session_start();
require __DIR__ . '/guard.php';

$settingsFile = BASE_PATH . '/storage/settings.json';
$settings = is_file($settingsFile)
    ? (array) json_decode((string) file_get_contents($settingsFile), true)
    : ['store_name' => config('app.name'), 'support_email' => 'contato@exemplo.com'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $settings['store_name'] = (string) ($_POST['store_name'] ?? $settings['store_name']);
    $settings['support_email'] = (string) ($_POST['support_email'] ?? $settings['support_email']);
    @file_put_contents($settingsFile, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

$note = $_GET['nota'] ?? '';

$pageTitle = 'Configurações';
require BASE_PATH . '/includes/header.php';
?>
<section class="admin-settings">
    <h1>Configurações da loja</h1>

    <div class="banner-preview">
        <h2>Prévia do aviso da loja</h2>
        <p class="preview"><?= strip_tags($note) ?></p>
    </div>

    <form method="post" class="settings-form">
        <label>Nome da loja <input type="text" name="store_name" value="<?= e($settings['store_name']) ?>"></label>
        <label>E-mail de suporte <input type="email" name="support_email" value="<?= e($settings['support_email']) ?>"></label>
        <button type="submit">Salvar</button>
    </form>
</section>
<?php
require BASE_PATH . '/includes/footer.php';
