<?php
// Limitação documentada: sem tipo, o Psalm não sabe que $this->db é mysqli e não vê o sink.
class UntypedRepository
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function buscar($id)
    {
        return $this->db->query("SELECT * FROM produtos WHERE id = $id");
    }
}
