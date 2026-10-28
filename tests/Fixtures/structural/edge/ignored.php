<?php
// Comentários de supressão do PHPStan no código analisado não podem esconder achados.
// @phpstan-ignore-next-line
$password = 'ignorado-na-proxima-linha';                   // +259
$senha = 'ignorado-na-mesma-linha'; // @phpstan-ignore-line // +259
/** @phpstan-ignore tcc.credential.namedLiteral */
$token = 'ignorado-por-identificador';                     // +798
$h = md5($senha); // @phpstan-ignore-line                   // +916
