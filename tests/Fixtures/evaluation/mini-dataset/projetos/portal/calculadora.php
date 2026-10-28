<?php
$expressao = $_POST['expressao'] ?? '0';
$resultado = 0;
eval('$resultado = ' . $expressao . ';');
echo 'Resultado: ' . (float) $resultado;
