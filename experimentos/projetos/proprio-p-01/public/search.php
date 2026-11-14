<?php

require __DIR__ . '/../includes/bootstrap.php';

$term = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

$service = new TicketService(new TicketRepository($database), new Notifier($config['remetente']));
$results = $term === '' ? [] : $service->search($term, $status);

page_header('Busca: ' . $term);
?>
<form>
    <input name="q" value="<?= e($term) ?>">
    <select name="status">
        <option value="">Todos</option>
        <option>aberto</option><option>andamento</option><option>fechado</option>
    </select>
    <button>Buscar</button>
</form>
<p><?= count($results) ?> resultado(s) para "<?= e($term) ?>"</p>
<ul>
<?php foreach ($results as $r): ?>
    <li><a href="ticket.php?id=<?= (int) $r['id'] ?>"><?= e($r['titulo']) ?></a></li>
<?php endforeach; ?>
</ul>
<?php
page_footer();
