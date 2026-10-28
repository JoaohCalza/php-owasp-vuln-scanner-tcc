<?php
// Decisão 2 de 27/10/2026 (saída e chamada dinâmica) e os callbacks similares a array_map/usort (seção 4 do escopo).
$nome = $_GET['nome'];
var_export($nome);
$funcao = $_GET['funcao'];
forward_static_call($funcao);
forward_static_call_array($funcao, []);
register_shutdown_function($funcao);
register_tick_function($funcao);
$lista = [3, 1, 2];
uasort($lista, $funcao);
uksort($lista, $funcao);
array_walk($lista, $funcao);
array_walk_recursive($lista, $funcao);
array_reduce($lista, $funcao);

// Negativos: var_export que devolve o texto e whitelist
$texto = var_export($nome, true);
if (in_array($funcao, ['strtoupper', 'strtolower'], true)) {
    register_shutdown_function($funcao);
    array_walk($lista, $funcao);
    forward_static_call($funcao);
}
