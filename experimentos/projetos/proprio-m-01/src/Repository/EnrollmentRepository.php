<?php

namespace Escola\Repository;

use Escola\Support\Database;

class EnrollmentRepository
{
    public const STATUSES = ['ativa', 'trancada', 'cancelada', 'concluida'];

    public function __construct(private Database $db)
    {
    }

    public function find(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT m.*, a.nome AS aluno, t.nome AS turma
               FROM matriculas m
               JOIN alunos a ON a.id = m.aluno_id
               JOIN turmas t ON t.id = m.turma_id
              WHERE m.id = ?',
            [$id]
        );
    }

    public function listByYear(int $year, int $limit, int $offset): array
    {
        return $this->db->fetchAll(
            'SELECT m.id, m.status, m.data_matricula, a.nome AS aluno, a.matricula, t.nome AS turma
               FROM matriculas m
               JOIN alunos a ON a.id = m.aluno_id
               JOIN turmas t ON t.id = m.turma_id
              WHERE m.ano_letivo = :ano
           ORDER BY m.data_matricula DESC
              LIMIT :limite OFFSET :inicio',
            ['ano' => $year, 'limite' => $limit, 'inicio' => $offset]
        );
    }

    public function countByYear(int $year): int
    {
        $row = $this->db->fetchOne('SELECT COUNT(*) AS total FROM matriculas WHERE ano_letivo = ?', [$year]);
        return (int) ($row['total'] ?? 0);
    }

    public function countByStatus(string $year, string $status): int
    {
        $sql = 'SELECT COUNT(*) FROM matriculas WHERE ano_letivo = ' . $year . " AND status = '" . $status . "'";
        return (int) $this->db->scalar($sql);
    }

    public function activeFor(int $studentId, int $year): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM matriculas WHERE aluno_id = ? AND ano_letivo = ? AND status = 'ativa'",
            [$studentId, $year]
        );
    }

    public function create(int $studentId, int $classId, int $year): int
    {
        return $this->db->insert('matriculas', [
            'aluno_id' => $studentId,
            'turma_id' => $classId,
            'ano_letivo' => $year,
            'status' => 'ativa',
            'data_matricula' => date('Y-m-d'),
        ]);
    }

    public function addDocument(int $enrollmentId, string $category, string $path, string $originalName): void
    {
        $this->db->insert('matricula_documentos', [
            'matricula_id' => $enrollmentId,
            'categoria' => $category,
            'caminho' => $path,
            'nome_original' => $originalName,
            'enviado_em' => date('Y-m-d H:i:s'),
        ]);
    }
}
