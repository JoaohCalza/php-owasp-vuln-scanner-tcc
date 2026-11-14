<?php

namespace Escola\Repository;

use Escola\Support\Database;

class EventRepository
{
    public function __construct(private Database $db)
    {
    }

    public function between(string $start, string $end): array
    {
        return $this->db->fetchAll(
            'SELECT id, data, tipo, titulo, descricao FROM calendario WHERE data BETWEEN ? AND ? ORDER BY data, tipo',
            [$start, $end]
        );
    }

    public function upcoming(int $limit = 5): array
    {
        return $this->db->fetchAll(
            'SELECT data, tipo, titulo FROM calendario WHERE data >= CURDATE() ORDER BY data LIMIT ' . max(1, min(20, $limit))
        );
    }
}
