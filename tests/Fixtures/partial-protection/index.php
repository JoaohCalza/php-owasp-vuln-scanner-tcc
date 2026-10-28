<?php
// Proteção parcial: o achado é reportado com a severidade base da categoria menos 1 nível. Ver expected.json.
$conn = mysqli_connect('localhost', 'app', getenv('DB_PASS'), 'loja');
$mysqli = new mysqli('localhost', 'app', getenv('DB_PASS'), 'loja');
$pdo = new PDO('sqlite::memory:');
mysqli_query($conn, 'SELECT * FROM usuarios WHERE id = ' . mysqli_real_escape_string($conn, $_GET['a']));
mysqli_query($conn, "SELECT * FROM usuarios WHERE nome = '" . $mysqli->real_escape_string($_GET['b']) . "'");
mysqli_query($conn, 'SELECT * FROM usuarios WHERE id = ' . addslashes($_GET['c']));
$pdo->query('SELECT * FROM usuarios WHERE nome = ' . $pdo->quote($_GET['d']));
echo strip_tags($_GET['e']);
echo filter_var($_GET['f'], FILTER_SANITIZE_SPECIAL_CHARS);
system('ls -l ' . escapeshellcmd($_GET['g']));
include basename($_GET['h']);
mysqli_query($conn, 'SELECT * FROM usuarios WHERE id = ' . mysqli_escape_string($conn, $_GET['i']));

// Um caminho com proteção parcial e outro sem proteção até o mesmo sink: vale o pior caso (severidade base)
$usuario = mysqli_real_escape_string($conn, $_POST['usuario']);
$senha = $_POST['senha'];
mysqli_query($conn, "SELECT * FROM usuarios WHERE usuario = '$usuario' AND senha = '$senha'");
echo strip_tags($_GET['j']) . $_GET['k'];

// Proteção parcial de OUTRA categoria não reduz a severidade
echo mysqli_real_escape_string($conn, $_GET['l']);
mysqli_query($conn, 'SELECT * FROM usuarios WHERE id = ' . strip_tags($_GET['m']));
system('ls -l ' . basename($_GET['n']));

// Negativos: basename é sanitizer completo de Path Traversal; escapeshellarg, de Command Injection
readfile('uploads/' . basename($_GET['o']));
system('ls -l ' . escapeshellarg($_GET['p']));
