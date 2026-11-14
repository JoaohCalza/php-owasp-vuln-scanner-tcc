<?php

namespace Escola\Repository;

use Escola\Support\Database;

class ClassroomRepository
{
    public function __construct(private Database $db)
    {
    }

    public function all(int $year): array
    {
        return $this->db->fetchAll(
            "SELECT t.*, (SELECT COUNT(*) FROM alunos a WHERE a.turma_id = t.id AND a.situacao = 'ativo') AS matriculados
               FROM turmas t
              WHERE t.ano_letivo = ?
           ORDER BY t.serie, t.nome",
            [$year]
        );
    }

    public function find(int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM turmas WHERE id = ?', [$id]);
    }

    public function bySeries(string $series, int $year): array
    {
        $sql = "SELECT t.*, p.nome AS professor_regente
                  FROM turmas t
                  LEFT JOIN professores p ON p.id = t.regente_id
                 WHERE t.ano_letivo = " . $year . "
                   AND t.serie = '" . $series . "'
              ORDER BY t.turno, t.nome";
        $rows = $this->db->pdo()->query($sql)->fetchAll();
        return $rows ?: [];
    }

    public function seriesList(): array
    {
        return array_column($this->db->select('SELECT DISTINCT serie FROM turmas ORDER BY serie'), 'serie');
    }

    public function occupancy(int $year): array
    {
        return $this->db->fetchAll(
            "SELECT t.nome, t.serie, t.turno, t.vagas,
                    (SELECT COUNT(*) FROM matriculas m WHERE m.turma_id = t.id AND m.status = 'ativa') AS matriculados
               FROM turmas t
              WHERE t.ano_letivo = ?
           ORDER BY t.serie, t.nome",
            [$year]
        );
    }

    public function hasVacancy(int $classId): bool
    {
        $row = $this->db->fetchOne(
            "SELECT t.vagas, (SELECT COUNT(*) FROM matriculas m WHERE m.turma_id = t.id AND m.status = 'ativa') AS ocupadas
               FROM turmas t WHERE t.id = ?",
            [$classId]
        );
        return $row !== null && (int) $row['ocupadas'] < (int) $row['vagas'];
    }
}
