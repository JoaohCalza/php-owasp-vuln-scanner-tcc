<?php

namespace Escola\Repository;

use Escola\Support\Database;

class SubjectRepository
{
    public function __construct(private Database $db)
    {
    }

    public function all(): array
    {
        return $this->db->fetchAll('SELECT id, nome, carga_horaria FROM disciplinas ORDER BY nome');
    }

    public function forTeacher(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT DISTINCT d.id, d.nome
               FROM turma_disciplinas td
               JOIN disciplinas d ON d.id = td.disciplina_id
               JOIN professores p ON p.id = td.professor_id
              WHERE p.usuario_id = ?
           ORDER BY d.nome',
            [$userId]
        );
    }
}
