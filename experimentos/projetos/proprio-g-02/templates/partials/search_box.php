<?php

declare(strict_types=1);

$acaoBusca = $acaoBusca ?? '';
$rotuloBusca = $rotuloBusca ?? 'Buscar';
?>
<form class="row g-2 align-items-end mb-3" method="get" action="<?= e($acaoBusca) ?>">
    <div class="col-md-6">
        <label class="form-label" for="termo"><?= e($rotuloBusca) ?></label>
        <input class="form-control" type="search" id="termo" name="termo" value="<?= $termo ?>" autocomplete="off">
    </div>
    <div class="col-auto">
        <button class="btn btn-primary" type="submit">Buscar</button>
        <a class="btn btn-link" href="<?= e($acaoBusca) ?>">Limpar</a>
    </div>
</form>
