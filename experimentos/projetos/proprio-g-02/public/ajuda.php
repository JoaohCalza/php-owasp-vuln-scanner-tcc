<?php

declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/auth.php';

require_login();

$topico = $_GET['topico'] ?? 'inicio';
$topicos = ['inicio' => 'Primeiros passos', 'agenda' => 'Agenda', 'exames' => 'Exames', 'faturamento' => 'Faturamento'];

$pageTitle = 'Ajuda';
require __DIR__ . '/../includes/layout/header.php';
?>
<div class="row">
    <nav class="col-md-3">
        <div class="list-group">
            <?php foreach ($topicos as $chave => $rotulo): ?>
                <a class="list-group-item list-group-item-action" href="<?= e(url('/ajuda.php', ['topico' => $chave])) ?>"><?= e($rotulo) ?></a>
            <?php endforeach; ?>
        </div>
    </nav>
    <article class="col-md-9">
        <?php include __DIR__ . '/../templates/ajuda/' . $topico . '.php'; ?>
    </article>
</div>
<?php require __DIR__ . '/../includes/layout/footer.php';
