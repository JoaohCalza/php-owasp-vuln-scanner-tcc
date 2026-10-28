<?php
$destino = $_POST['destino'] ?? 'backup.sql';
$comando = 'mysqldump loja > /var/backups/' . $destino;

if (isset($_POST['executar'])) {
    system($comando);
}
