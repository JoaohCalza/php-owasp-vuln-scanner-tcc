<?php

namespace Escola\Repository;

use Escola\Support\Database;

class GradeRepository
{
    public function __construct(private Database $db)
    {
    }

    public function sheet(int $classId, int $subjectId, int $term, string $orderBy): array
    {
        $sql = 'SELECT a.id AS aluno_id, a.matricula, a.nome, n.nota, n.recuperacao, n.atualizado_em
                  FROM alunos a
                  LEFT JOIN notas n ON n.aluno_id = a.id
                       AND n.disciplina_id = ' . $subjectId . '
                       AND n.bimestre = ' . $term . "
                 WHERE a.turma_id = " . $classId . " AND a.situacao = 'ativo'
              ORDER BY " . $orderBy;
        return $this->db->select($sql);
    }

    public function save(int $studentId, int $subjectId, int $term, ?float $grade, ?float $recovery): void
    {
        $this->db->execute(
            'INSERT INTO notas (aluno_id, disciplina_id, bimestre, nota, recuperacao, atualizado_em)
             VALUES (:aluno, :disciplina, :bimestre, :nota, :recuperacao, NOW())
             ON DUPLICATE KEY UPDATE nota = VALUES(nota), recuperacao = VALUES(recuperacao), atualizado_em = NOW()',
            [
                'aluno' => $studentId,
                'disciplina' => $subjectId,
                'bimestre' => $term,
                'nota' => $grade,
                'recuperacao' => $recovery,
            ]
        );
    }

    public function forStudent(int $studentId, int $year): array
    {
        return $this->db->fetchAll(
            'SELECT d.id AS disciplina_id, d.nome AS disciplina, n.bimestre, n.nota, n.recuperacao
               FROM notas n
               JOIN disciplinas d ON d.id = n.disciplina_id
              WHERE n.aluno_id = ? AND YEAR(n.atualizado_em) = ?
           ORDER BY d.nome, n.bimestre',
            [$studentId, $year]
        );
    }

    public function pendingEntries(int $term): array
    {
        return $this->db->fetchAll(
            "SELECT t.nome AS turma, d.nome AS disciplina, COUNT(a.id) - COUNT(n.id) AS pendentes
               FROM turma_disciplinas td
               JOIN turmas t ON t.id = td.turma_id
               JOIN disciplinas d ON d.id = td.disciplina_id
               JOIN alunos a ON a.turma_id = t.id AND a.situacao = 'ativo'
               LEFT JOIN notas n ON n.aluno_id = a.id AND n.disciplina_id = d.id AND n.bimestre = ?
           GROUP BY t.nome, d.nome
             HAVING pendentes > 0
           ORDER BY pendentes DESC",
            [$term]
        );
    }
}
