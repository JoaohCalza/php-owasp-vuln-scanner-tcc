<?php

class TicketRepository
{
    public function __construct(private Database $db)
    {
    }

    public function find(int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM chamados WHERE id = :id', ['id' => $id]);
    }

    public function latest(int $limit): array
    {
        return $this->db->fetchAll('SELECT * FROM chamados ORDER BY criado_em DESC LIMIT ' . (int) $limit);
    }

    public function search(string $where): array
    {
        $sql = 'SELECT id, titulo, status, criado_em FROM chamados WHERE ' . $where . ' ORDER BY criado_em DESC';
        return $this->db->select($sql);
    }

    public function close(int $id): void
    {
        $this->db->execute("UPDATE chamados SET status = 'fechado' WHERE id = :id", ['id' => $id]);
    }
}
