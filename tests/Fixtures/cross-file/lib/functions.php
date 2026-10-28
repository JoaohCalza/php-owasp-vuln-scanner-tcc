<?php
// Função definida em outro arquivo: o sink fica aqui, a origem no index.php.
function buscarProduto(mysqli $conn, string $id)
{
    return mysqli_query($conn, "SELECT * FROM produtos WHERE id = $id");
}
