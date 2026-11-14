<?php

use Escola\Repository\EventRepository;
use Escola\Support\CalendarFilter;
use Escola\Support\CalendarRenderer;

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/guard.php';

$filtro = new CalendarFilter(
    $_GET['mes'] ?? date('n'),
    $_GET['ano'] ?? date('Y'),
    $_GET['busca'] ?? '',
    $_GET['tipo'] ?? ''
);

$eventos = (new EventRepository($database))->between(
    $filtro->firstDay()->format('Y-m-d'),
    $filtro->lastDay()->format('Y-m-d')
);
$calendario = new CalendarRenderer($filtro, $eventos);
$anterior = $filtro->previous();
$proximo = $filtro->next();

$tipos = ['' => 'Todos', 'aula' => 'Aulas', 'feriado' => 'Feriados', 'avaliacao' => 'Avaliações', 'reuniao' => 'Reuniões', 'evento' => 'Eventos'];

page_header('Calendário escolar', 'calendario.php');
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <a class="btn btn-sm btn-outline-secondary" href="?mes=<?= $anterior['mes'] ?>&amp;ano=<?= $anterior['ano'] ?>">&laquo; Anterior</a>
    <div class="text-center">
        <?php $calendario->renderHeading(); ?>
    </div>
    <a class="btn btn-sm btn-outline-secondary" href="?mes=<?= $proximo['mes'] ?>&amp;ano=<?= $proximo['ano'] ?>">Próximo &raquo;</a>
</div>

<form class="row g-2 mb-3" method="get">
    <div class="col-md-2">
        <input class="form-control" type="number" name="mes" min="1" max="12" value="<?= $filtro->month() ?>">
    </div>
    <div class="col-md-2">
        <input class="form-control" type="number" name="ano" value="<?= (int) ($_GET['ano'] ?? date('Y')) ?>">
    </div>
    <div class="col-md-3">
        <select class="form-select" name="tipo">
            <?php foreach ($tipos as $valor => $rotulo): ?>
                <option value="<?= e($valor) ?>"<?= $valor === $filtro->type() ? ' selected' : '' ?>><?= e($rotulo) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <input class="form-control" type="search" name="busca" placeholder="Buscar evento" value="<?= e($filtro->term()) ?>">
    </div>
    <div class="col-md-2 d-grid">
        <button class="btn btn-primary">Filtrar</button>
    </div>
</form>

<?php $calendario->renderGrid(); ?>
<p class="small text-muted"><?= $calendario->countEvents() ?> evento(s) no período.</p>
<?php
page_footer();
