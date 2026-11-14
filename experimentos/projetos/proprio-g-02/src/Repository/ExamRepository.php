<?php

declare(strict_types=1);

namespace Clinica\Repository;

use Clinica\Entity\Exam;
use Clinica\Infra\Database\Connection;

final class ExamRepository
{
    private const SELECT = 'SELECT e.id, e.paciente_id, e.codigo_tuss, e.descricao, e.situacao, e.protocolo_lab,
                e.arquivo_laudo, e.solicitado_em, e.liberado_em
            FROM exames e';

    private Connection $db;

    public function __construct(Connection $db)
    {
        $this->db = $db;
    }

    public function find(int $id): ?Exam
    {
        $row = $this->db->fetchOne(self::SELECT . ' WHERE e.id = ?', [$id]);

        return $row === null ? null : Exam::fromRow($row);
    }

    public function findByProtocol(string $protocol): ?Exam
    {
        $row = $this->db->fetchOne(self::SELECT . ' WHERE e.protocolo_lab = ?', [$protocol]);

        return $row === null ? null : Exam::fromRow($row);
    }

    public function listByStatus(string $status, int $limit): array
    {
        $rows = $this->db->fetchAll(
            self::SELECT . " WHERE e.situacao = '" . $status . "' ORDER BY e.solicitado_em DESC LIMIT " . $limit
        );

        return array_map([Exam::class, 'fromRow'], $rows);
    }

    public function search(string $term, int $limit): array
    {
        $rows = $this->db->fetchAll(
            self::SELECT . ' JOIN pacientes p ON p.id = e.paciente_id
              WHERE e.descricao LIKE :termo OR p.nome LIKE :termo
              ORDER BY e.solicitado_em DESC LIMIT ' . $limit,
            ['termo' => '%' . $term . '%']
        );

        return array_map([Exam::class, 'fromRow'], $rows);
    }

    public function ofPatient(int $patientId): array
    {
        $rows = $this->db->fetchAll(self::SELECT . ' WHERE e.paciente_id = ? ORDER BY e.solicitado_em DESC', [$patientId]);

        return array_map([Exam::class, 'fromRow'], $rows);
    }

    public function attachReport(int $examId, string $storedName): void
    {
        $this->db->execute(
            'UPDATE exames SET arquivo_laudo = ?, situacao = \'liberado\', liberado_em = NOW() WHERE id = ?',
            [$storedName, $examId]
        );
    }

    public function updateStatusByProtocol(string $protocol, string $status): int
    {
        return $this->db->execute('UPDATE exames SET situacao = ? WHERE protocolo_lab = ?', [$status, $protocol]);
    }

    public function pendingWithLab(): array
    {
        return $this->db->fetchAll(
            'SELECT id, protocolo_lab, solicitado_em FROM exames
              WHERE protocolo_lab IS NOT NULL AND situacao IN (\'coletado\', \'em_analise\')
              ORDER BY solicitado_em'
        );
    }

    public function averageTurnaround(): float
    {
        return (float) $this->db->fetchValue(
            'SELECT COALESCE(AVG(DATEDIFF(liberado_em, solicitado_em)), 0) FROM exames WHERE liberado_em IS NOT NULL'
        );
    }
}
