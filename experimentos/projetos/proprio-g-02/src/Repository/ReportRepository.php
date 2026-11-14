<?php

declare(strict_types=1);

namespace Clinica\Repository;

use Clinica\Infra\Database\Connection;
use Clinica\Support\ReportCriteria;

final class ReportRepository
{
    private Connection $db;

    public function __construct(Connection $db)
    {
        $this->db = $db;
    }

    public function production(ReportCriteria $criteria): array
    {
        $conditions = ['a.situacao = \'realizada\'', 'a.inicio BETWEEN :inicio AND :fim'];
        $params = [
            'inicio' => $criteria->period()->startDateTime(),
            'fim' => $criteria->period()->endDateTime(),
        ];

        if ($criteria->doctorId() !== null) {
            $conditions[] = 'a.medico_id = :medico';
            $params['medico'] = $criteria->doctorId();
        }

        $grouping = $criteria->groupBy();

        $sql = 'SELECT ' . $grouping . ' AS grupo, COUNT(*) AS atendimentos, SUM(g.valor_centavos) AS faturado
                  FROM agendamentos a
                  JOIN medicos m ON m.id = a.medico_id
                  LEFT JOIN guias g ON g.agendamento_id = a.id
                 WHERE ' . implode(' AND ', $conditions) . '
                 GROUP BY ' . $grouping . '
                 ORDER BY atendimentos DESC';

        $statement = $this->db->pdo()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public function noShows(ReportCriteria $criteria): array
    {
        return $this->db->fetchAll(
            'SELECT p.nome, p.telefone, COUNT(*) AS faltas, MAX(a.inicio) AS ultima
               FROM agendamentos a JOIN pacientes p ON p.id = a.paciente_id
              WHERE a.situacao = \'falta\' AND a.inicio BETWEEN ? AND ?
              GROUP BY p.id, p.nome, p.telefone
             HAVING faltas >= 2
              ORDER BY faltas DESC',
            [$criteria->period()->startDateTime(), $criteria->period()->endDateTime()]
        );
    }

    public function insuranceSummary(ReportCriteria $criteria): array
    {
        $sql = 'SELECT c.nome AS convenio, COUNT(g.id) AS guias, SUM(g.valor_centavos) AS bruto, SUM(g.glosa_centavos) AS glosa
                  FROM guias g JOIN convenios c ON c.id = g.convenio_id
                 WHERE g.emitida_em BETWEEN ? AND ?';
        $params = [$criteria->period()->startDateTime(), $criteria->period()->endDateTime()];

        if ($criteria->insuranceId() !== null) {
            $sql .= ' AND g.convenio_id = ?';
            $params[] = $criteria->insuranceId();
        }

        return $this->db->fetchAll($sql . ' GROUP BY c.nome ORDER BY bruto DESC', $params);
    }

    public function occupancy(ReportCriteria $criteria): array
    {
        return $this->db->fetchAll(
            'SELECT m.nome AS medico, DATE(a.inicio) AS dia, COUNT(*) AS consultas, SUM(a.duracao_min) AS minutos
               FROM agendamentos a JOIN medicos m ON m.id = a.medico_id
              WHERE a.inicio BETWEEN ? AND ? AND a.situacao IN (\'agendada\', \'confirmada\', \'realizada\')
              GROUP BY m.nome, DATE(a.inicio)
              ORDER BY dia, medico',
            [$criteria->period()->startDateTime(), $criteria->period()->endDateTime()]
        );
    }
}
