<?php
namespace App\Seguranca;

use PDO;
use function md5 as resumo;

// Funções globais chamadas dentro de um namespace (sem "use function") continuam sendo as globais.
$a = md5($senha);                                           // +916
$b = \sha1($password);                                      // +916 com barra invertida
$c = resumo($senha);                                        // - alias de "use function": não é reconhecido (limite)
$d = new PDO('mysql:host=x', 'u', 'ns-senha');              // +259
