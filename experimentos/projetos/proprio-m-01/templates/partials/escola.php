<?php
$schoolName = $config['nome'] ?? 'Escola';
$schoolYear = (int) ($config['ano_letivo'] ?? date('Y'));
?>
<div class="d-flex align-items-center mb-2">
    <img src="<?= e(asset('img/brasao.png')) ?>" alt="" width="56" height="56" class="me-3">
    <div>
        <strong class="d-block"><?= e($schoolName) ?></strong>
        <span class="text-muted small">Secretaria Municipal de Educação · Ano letivo <?= $schoolYear ?></span>
    </div>
</div>
