<?php
// Decisão 2 de 27/10/2026: sinks nativos do Psalm incorporados ao escopo (SQL, no argumento da consulta).
$id = $_GET['id'];
$mysqli = new mysqli('localhost', 'app', getenv('DB_PASS'), 'loja');
mysqli_prepare($mysqli, "SELECT * FROM produtos WHERE id = $id");
$stmt = $mysqli->stmt_init();
$stmt->prepare("SELECT * FROM produtos WHERE id = $id");
mysqli_stmt_prepare($stmt, "SELECT * FROM produtos WHERE id = $id");
new mysqli_stmt($mysqli, "SELECT * FROM produtos WHERE id = $id");
$pg = pg_connect('dbname=loja');
pg_exec($pg, "SELECT * FROM produtos WHERE id = $id");
pg_prepare($pg, 'busca', "SELECT * FROM produtos WHERE id = $id");
pg_query_params($pg, "SELECT * FROM produtos WHERE id = $id", []);
pg_send_prepare($pg, 'busca', "SELECT * FROM produtos WHERE id = $id");
pg_send_query_params($pg, "SELECT * FROM produtos WHERE id = $id", []);
pg_put_line($pg, "$id\tproduto\n");
$mysqli->execute_query("SELECT * FROM produtos WHERE id = $id");
mysqli_execute_query($mysqli, "SELECT * FROM produtos WHERE id = $id");

// Negativos: o dado vai só nos parâmetros, não na consulta
$preparada = mysqli_prepare($mysqli, 'SELECT * FROM produtos WHERE id = ?');
mysqli_stmt_bind_param($preparada, 'i', $id);
pg_query_params($pg, 'SELECT * FROM produtos WHERE id = $1', [$id]);
pg_prepare($pg, 'segura', 'SELECT * FROM produtos WHERE id = $1');
pg_execute($pg, 'segura', [$id]);
pg_send_query_params($pg, 'SELECT * FROM produtos WHERE id = $1', [$id]);
$mysqli->execute_query('SELECT * FROM produtos WHERE id = ?', [$id]);
