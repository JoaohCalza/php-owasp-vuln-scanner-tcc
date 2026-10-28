<?php
// 4. Code Injection: cada sink do escopo (positivo) e a whitelist (negativo). Ver expected.json.
$codigo = $_GET['codigo'];
eval($codigo);
assert($codigo);
create_function('$a', $codigo);
call_user_func($codigo);
call_user_func_array($codigo, []);
$codigo();
array_map($codigo, [1, 2]);
$lista = [3, 1, 2];
usort($lista, $codigo);

// Negativos: não existe sanitizer genérico; só whitelist neutraliza
$funcao = match ($codigo) {
    'maiusculas' => 'strtoupper',
    default => 'strtolower',
};
echo $funcao('texto');
if (in_array($codigo, ['strtoupper', 'strtolower'], true)) {
    call_user_func($codigo, 'texto');
}
