<?php

require __DIR__ . '/../includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$repo = new TicketRepository($database);
$ticket = $repo->find($id);

if ($ticket === null) {
    http_response_code(404);
    page_header('Chamado não encontrado');
    page_footer();
    exit;
}

page_header('Chamado #' . $id);
?>
<p><strong><?= e($ticket['titulo']) ?></strong> (<?= e($ticket['status']) ?>)</p>
<p><?= nl2br(e($ticket['descricao'])) ?></p>
<p>Aberto em <?= format_date($ticket['criado_em']) ?></p>
<?php if ($ticket['status'] !== 'fechado'): ?>
<form method="post" action="close.php">
    <input type="hidden" name="id" value="<?= $id ?>">
    <label>Avisar o solicitante: <input type="email" name="email"></label>
    <button>Encerrar chamado</button>
</form>
<?php endif;
page_footer();
