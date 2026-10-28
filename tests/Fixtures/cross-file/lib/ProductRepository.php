<?php
// Método de instância com o objeto de conexão injetado (propriedade tipada).
class ProductRepository
{
    public function __construct(private mysqli $db)
    {
    }

    public function buscarPorNome(string $nome)
    {
        return $this->db->query("SELECT * FROM produtos WHERE nome = '$nome'");
    }
}
