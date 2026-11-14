<?php

$porStatus = [];
foreach ($viewData['tickets'] as $t) {
    $porStatus[$t['status']] = ($porStatus[$t['status']] ?? 0) + 1;
}
?>
<h2>Resumo</h2>
<ul>
<?php foreach ($porStatus as $status => $total): ?>
    <li><?= e($status) ?>: <?= (int) $total ?></li>
<?php endforeach; ?>
</ul>
