<?php

namespace Escola\Repository;

use Escola\Support\Database;

class StudentRepository
{
    public function __construct(private Database $db)
    {
    }

    public function find(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT a.*, t.nome AS turma_nome, t.serie, t.turno
               FROM alunos a
               LEFT JOIN turmas t ON t.id = a.turma_id
              WHERE a.id = :id',
            ['id' => $id]
        );
    }

    public function findByRegistration(string $registration): ?array
    {
        return $this->db->fetchOne('SELECT * FROM alunos WHERE matricula = ?', [$registration]);
    }

    public function search(array $criteria): array
    {
        $where = ['1 = 1'];
        if (($criteria['nome'] ?? '') !== '') {
            $where[] = "(a.nome LIKE '%" . $criteria['nome'] . "%' OR a.matricula = '" . $criteria['nome'] . "')";
        }
        if (!empty($criteria['turma_id'])) {
            $where[] = 'a.turma_id = ' . (int) $criteria['turma_id'];
        }
        if (($criteria['situacao'] ?? '') !== '') {
            $where[] = "a.situacao = '" . $criteria['situacao'] . "'";
        }

        $sql = 'SELECT a.id, a.matricula, a.nome, a.data_nascimento, a.situacao, t.nome AS turma_nome
                  FROM alunos a
                  LEFT JOIN turmas t ON t.id = a.turma_id
                 WHERE ' . implode(' AND ', $where) . '
              ORDER BY a.nome
                 LIMIT 500';

        $statement = $this->db->pdo()->query($sql);
        return $statement === false ? [] : $statement->fetchAll();
    }

    public function byClassroom(int $classId): array
    {
        return $this->db->fetchAll(
            "SELECT id, matricula, nome, data_nascimento, situacao
               FROM alunos
              WHERE turma_id = ? AND situacao = 'ativo'
           ORDER BY nome",
            [$classId]
        );
    }

    public function changeStatus(int $id, string $status): void
    {
        $this->db->execute('UPDATE alunos SET situacao = ? WHERE id = ?', [$status, $id]);
    }

    public function countActive(): int
    {
        return (int) $this->db->scalar("SELECT COUNT(*) FROM alunos WHERE situacao = 'ativo'");
    }
}
