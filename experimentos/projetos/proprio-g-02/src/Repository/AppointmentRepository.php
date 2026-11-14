<?php

declare(strict_types=1);

namespace Clinica\Repository;

use Clinica\Entity\Appointment;
use Clinica\Infra\Database\Connection;

final class AppointmentRepository
{
    private const BASE_SELECT = 'SELECT a.id, a.paciente_id, p.nome AS paciente_nome, a.medico_id, m.nome AS medico_nome,
                a.inicio, a.duracao_min, a.situacao, a.tipo, a.observacao
            FROM agendamentos a
            JOIN pacientes p ON p.id = a.paciente_id
            JOIN medicos m ON m.id = a.medico_id';

    private Connection $db;

    public function __construct(Connection $db)
    {
        $this->db = $db;
    }

    public function find(int $id): ?Appointment
    {
        $row = $this->db->fetchOne(self::BASE_SELECT . ' WHERE a.id = ?', [$id]);

        return $row === null ? null : Appointment::fromRow($row);
    }

    public function listByFilter(string $where): array
    {
        $sql = self::BASE_SELECT . ' WHERE ' . $where . ' ORDER BY a.inicio';

        $rows = $this->db->pdo()->query($sql)->fetchAll();

        return array_map([Appointment::class, 'fromRow'], $rows);
    }

    public function between(string $start, string $end, ?int $doctorId = null): array
    {
        $sql = self::BASE_SELECT . ' WHERE a.inicio BETWEEN :inicio AND :fim AND a.situacao <> \'cancelada\'';
        $params = ['inicio' => $start, 'fim' => $end];

        if ($doctorId !== null) {
            $sql .= ' AND a.medico_id = :medico';
            $params['medico'] = $doctorId;
        }

        $rows = $this->db->fetchAll($sql . ' ORDER BY a.inicio', $params);

        return array_map([Appointment::class, 'fromRow'], $rows);
    }

    public function create(array $data): int
    {
        return $this->db->insert('agendamentos', [
            'paciente_id' => $data['paciente_id'],
            'medico_id' => $data['medico_id'],
            'inicio' => $data['inicio'],
            'duracao_min' => $data['duracao_min'],
            'situacao' => 'agendada',
            'tipo' => $data['tipo'],
            'observacao' => $data['observacao'] ?: null,
            'criado_por' => $data['criado_por'],
        ]);
    }

    public function cancel(int $id, string $reason, int $userId): void
    {
        $this->db->execute(
            'UPDATE agendamentos SET situacao = \'cancelada\', motivo_cancelamento = ?, cancelado_por = ' . $userId
            . ', cancelado_em = NOW() WHERE id = ' . $id,
            [$reason]
        );
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->db->execute('UPDATE agendamentos SET situacao = ? WHERE id = ?', [$status, $id]);
    }

    public function countByStatus(string $start, string $end): array
    {
        $rows = $this->db->fetchAll(
            'SELECT situacao, COUNT(*) AS total FROM agendamentos WHERE inicio BETWEEN ? AND ? GROUP BY situacao',
            [$start, $end]
        );

        $totals = array_fill_keys(Appointment::STATUSES, 0);
        foreach ($rows as $row) {
            $totals[$row['situacao']] = (int) $row['total'];
        }

        return $totals;
    }

    public function noShowsOf(int $patientId): int
    {
        return (int) $this->db->fetchValue(
            'SELECT COUNT(*) FROM agendamentos WHERE paciente_id = ? AND situacao = \'falta\'',
            [$patientId]
        );
    }
}
