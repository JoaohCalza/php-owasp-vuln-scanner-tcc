<?php

$modelo = $modelo ?? 'padrao';
$periodo = $periodo ?? '';
$boletim = $boletim ?? [];
$geradoEm = date('d/m/Y H:i');

echo '<div class="boletim-frame">';
include __DIR__ . '/../templates/boletim/cabecalho.php';
include __DIR__ . '/../templates/boletim/' . $modelo . '.php';
include __DIR__ . '/../templates/boletim/rodape.php';
echo '</div>';
