<?php

namespace Escola\Repository;

use Escola\Support\Database;

class GuardianRepository
{
    public function __construct(private Database $db)
    {
    }

    public function byStudent(int $studentId): array
    {
        return $this->db->fetchAll(
            'SELECT r.id, r.nome, r.cpf, r.telefone, r.email, ar.parentesco, ar.principal
               FROM responsaveis r
               JOIN aluno_responsaveis ar ON ar.responsavel_id = r.id
              WHERE ar.aluno_id = ?
           ORDER BY ar.principal DESC, r.nome',
            [$studentId]
        );
    }

    public function findByCpf(string $cpf): ?array
    {
        return $this->db->fetchOne('SELECT * FROM responsaveis WHERE cpf = ?', [preg_replace('/\D/', '', $cpf)]);
    }

    public function storeAccessHash(int $guardianId, string $hash): void
    {
        $this->db->execute('UPDATE responsaveis SET hash_portal = ?, portal_ativo = 1 WHERE id = ?', [$hash, $guardianId]);
    }
}
