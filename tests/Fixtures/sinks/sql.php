<?php
// 1. SQL Injection: cada sink do escopo (positivo) e os sanitizers completos (negativos). Ver expected.json.
$id = $_GET['id'];
$conn = mysqli_connect('localhost', 'app', getenv('DB_PASS'), 'loja');
mysqli_query($conn, "SELECT * FROM produtos WHERE id = $id");
mysqli_multi_query($conn, "SELECT * FROM produtos WHERE id = $id");
mysqli_real_query($conn, "SELECT * FROM produtos WHERE id = $id");
$mysqli = new mysqli('localhost', 'app', getenv('DB_PASS'), 'loja');
$mysqli->query("SELECT * FROM produtos WHERE id = $id");
$mysqli->multi_query("SELECT * FROM produtos WHERE id = $id");
$mysqli->real_query("SELECT * FROM produtos WHERE id = $id");
$mysqli->prepare("SELECT * FROM produtos WHERE id = $id");
$pdo = new PDO('sqlite::memory:');
$pdo->query("SELECT * FROM produtos WHERE id = $id");
$pdo->exec("DELETE FROM produtos WHERE id = $id");
$pdo->prepare("SELECT * FROM produtos WHERE id = $id");
$pg = pg_connect('dbname=loja');
pg_query($pg, "SELECT * FROM produtos WHERE id = $id");
pg_send_query($pg, "SELECT * FROM produtos WHERE id = $id");
$sqlite = new SQLite3('loja.db');
$sqlite->query("SELECT * FROM produtos WHERE id = $id");
$sqlite->exec("DELETE FROM produtos WHERE id = $id");
sqlite_query($sqlite, "SELECT * FROM produtos WHERE id = $id");

// Negativos: prepared statement com bind e casts numéricos
$stmt = $mysqli->prepare('SELECT * FROM produtos WHERE id = ?');
$stmt->bind_param('i', $_GET['id']);
$stmt->execute();
$consulta = $pdo->prepare('SELECT * FROM produtos WHERE id = :id');
$consulta->bindValue(':id', $_GET['id']);
$consulta->execute([$_GET['id']]);
mysqli_query($conn, 'SELECT * FROM produtos WHERE id = ' . (int) $_GET['id']);
mysqli_query($conn, 'SELECT * FROM produtos WHERE id = ' . intval($_GET['id']));
mysqli_query($conn, 'SELECT * FROM produtos WHERE preco = ' . (float) $_GET['preco']);
