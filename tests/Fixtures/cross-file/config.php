<?php
// Carregado com require_once pelo index.php: as conexões criadas aqui são usadas lá.
$conn = new mysqli('localhost', 'app', getenv('DB_PASS'), 'loja');
$pdo = new PDO('mysql:host=localhost;dbname=loja', 'app', getenv('DB_PASS'));
