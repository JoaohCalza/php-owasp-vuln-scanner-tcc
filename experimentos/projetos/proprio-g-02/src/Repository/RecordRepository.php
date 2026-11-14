<?php

declare(strict_types=1);

namespace Clinica\Repository;

use Clinica\Infra\Database\Connection;

final class RecordRepository
{
    private Connection $db;

    public function __construct(Connection $db)
    {
        $this->db = $db;
    }

    public function entriesOf(int $patientId, int $limit = 50): array
    {
        return $this->db->fetchAll(
            'SELECT e.id, e.tipo, e.texto, e.cid10, e.registrado_em, m.nome AS medico
               FROM prontuario_entradas e
               JOIN medicos m ON m.id = e.medico_id
              WHERE e.paciente_id = ?
              ORDER BY e.registrado_em DESC
              LIMIT ' . (int) $limit,
            [$patientId]
        );
    }

    public function allergiesOf(int $patientId): array
    {
        return $this->db->fetchAll(
            'SELECT substancia, reacao, gravidade FROM alergias WHERE paciente_id = ? ORDER BY gravidade DESC',
            [$patientId]
        );
    }

    public function prescriptionsOf(int $patientId): array
    {
        return $this->db->fetchAll(
            'SELECT r.id, r.medicamento, r.posologia, r.inicio, r.fim, m.nome AS medico
               FROM receitas r JOIN medicos m ON m.id = r.medico_id
              WHERE r.paciente_id = ? AND (r.fim IS NULL OR r.fim >= CURDATE())
              ORDER BY r.inicio DESC',
            [$patientId]
        );
    }

    public function vitalSignsOf(int $patientId, int $limit = 10): array
    {
        return $this->db->fetchAll(
            'SELECT pressao, frequencia, temperatura, peso_kg, altura_cm, medido_em
               FROM sinais_vitais WHERE paciente_id = ? ORDER BY medido_em DESC LIMIT ' . (int) $limit,
            [$patientId]
        );
    }

    public function addEntry(int $patientId, int $doctorId, string $type, string $text, ?string $cid10): int
    {
        return $this->db->insert('prontuario_entradas', [
            'paciente_id' => $patientId,
            'medico_id' => $doctorId,
            'tipo' => $type,
            'texto' => $text,
            'cid10' => $cid10,
            'registrado_em' => date('Y-m-d H:i:s'),
        ]);
    }

    public function addVitalSigns(int $patientId, array $values): int
    {
        return $this->db->insert('sinais_vitais', [
            'paciente_id' => $patientId,
            'pressao' => $values['pressao'],
            'frequencia' => (int) $values['frequencia'],
            'temperatura' => (float) $values['temperatura'],
            'peso_kg' => (float) $values['peso_kg'],
            'altura_cm' => (int) $values['altura_cm'],
            'medido_em' => date('Y-m-d H:i:s'),
        ]);
    }
}
