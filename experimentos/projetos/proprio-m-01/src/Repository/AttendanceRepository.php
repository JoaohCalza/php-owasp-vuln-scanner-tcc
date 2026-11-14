<?php

namespace Escola\Repository;

use Escola\Support\Database;

class AttendanceRepository
{
    public function __construct(private Database $db)
    {
    }

    public function recentAbsences(int $days): array
    {
        $sql = "SELECT a.nome, t.nome AS turma, f.data_aula, f.status
                  FROM frequencia f
                  JOIN alunos a ON a.id = f.aluno_id
                  JOIN turmas t ON t.id = f.turma_id
                 WHERE f.status IN ('F', 'J')
                   AND f.data_aula >= DATE_SUB(CURDATE(), INTERVAL " . (int) $days . " DAY)
              ORDER BY f.data_aula DESC, a.nome";
        return $this->db->pdo()->query($sql)->fetchAll();
    }

    public function totalsForStudent(int $studentId, int $year): array
    {
        $row = $this->db->fetchOne(
            "SELECT COUNT(*) AS aulas, SUM(status IN ('F')) AS faltas, SUM(status = 'J') AS justificadas
               FROM frequencia
              WHERE aluno_id = ? AND YEAR(data_aula) = ?",
            [$studentId, $year]
        );
        return [
            'aulas' => (int) ($row['aulas'] ?? 0),
            'faltas' => (int) ($row['faltas'] ?? 0),
            'justificadas' => (int) ($row['justificadas'] ?? 0),
        ];
    }

    public function absencesBySubject(int $studentId, int $year): array
    {
        $rows = $this->db->fetchAll(
            "SELECT td.disciplina_id, COUNT(*) AS aulas, SUM(f.status = 'F') AS faltas
               FROM frequencia f
               JOIN turma_disciplinas td ON td.turma_id = f.turma_id
              WHERE f.aluno_id = ? AND YEAR(f.data_aula) = ?
           GROUP BY td.disciplina_id",
            [$studentId, $year]
        );
        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row['disciplina_id']] = ['aulas' => (int) $row['aulas'], 'faltas' => (int) $row['faltas']];
        }
        return $result;
    }

    public function belowMinimum(int $year, float $minimum): array
    {
        return $this->db->fetchAll(
            "SELECT a.nome AS aluno, t.nome AS turma, COUNT(*) AS aulas, SUM(f.status = 'F') AS faltas,
                    100 * (1 - SUM(f.status = 'F') / COUNT(*)) AS percentual
               FROM frequencia f
               JOIN alunos a ON a.id = f.aluno_id
               JOIN turmas t ON t.id = f.turma_id
              WHERE YEAR(f.data_aula) = ?
           GROUP BY a.id, a.nome, t.nome
             HAVING percentual < ?
           ORDER BY percentual",
            [$year, $minimum]
        );
    }
}
