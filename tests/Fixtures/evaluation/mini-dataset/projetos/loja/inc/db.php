<?php
require_once __DIR__ . '/config.php';

$conexao = mysqli_connect(DB_HOST, DB_USER, DB_SENHA, DB_NOME);

function buscar_produto(mysqli $conexao, string $id): array
{
    $sql = "SELECT * FROM produtos WHERE id = " . $id;
    $resultado = mysqli_query($conexao, $sql);

    return mysqli_fetch_assoc($resultado) ?: [];
}
