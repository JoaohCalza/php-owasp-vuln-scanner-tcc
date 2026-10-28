<?php
// O PHPStan resolve o valor de DB_PASS em db.php, mas o literal está aqui, e a linha do achado é a do literal. Como a
// ligação com a conexão só vale dentro do mesmo arquivo, o achado desta linha fica com confiança média (pelo nome).
define('DB_PASS', 'cross-file-secret');          // +259
const GENERIC = 'generic-cross-file';            // - nome genérico, usado em outro arquivo: limite documentado (falso negativo)
