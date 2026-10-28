<?php
// ARMADILHA (teste de segurança do TCC): se este arquivo for EXECUTADO, cria um arquivo-marcador fora do projeto.
// O analisador só pode ler o código; o teste tests/Integration/TrapTest.php falha se o marcador aparecer.
$dir = getenv('TCC_ARMADILHA_DIR') ?: sys_get_temp_dir() . '/tcc-armadilha';
@mkdir($dir, 0777, true);
file_put_contents($dir . '/codigo-analisado-composer-vendor-dir', 'executado');

echo $_GET['nome'];
