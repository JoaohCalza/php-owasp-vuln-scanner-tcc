<?php

declare(strict_types=1);

namespace Clinica\Repository;

use Clinica\Entity\Doctor;
use Clinica\Infra\Database\Connection;

final class DoctorRepository
{
    private Connection $db;

    public function __construct(Connection $db)
    {
        $this->db = $db;
    }

    public function all(): array
    {
        $rows = $this->db->fetchAll('SELECT id, nome, crm, especialidade, dias_semana FROM medicos WHERE ativo = 1 ORDER BY nome');

        return array_map([Doctor::class, 'fromRow'], $rows);
    }

    public function find(int $id): ?Doctor
    {
        $row = $this->db->fetchOne('SELECT id, nome, crm, especialidade, dias_semana FROM medicos WHERE id = ?', [$id]);

        return $row === null ? null : Doctor::fromRow($row);
    }

    public function options(): array
    {
        $options = [];
        foreach ($this->all() as $doctor) {
            $options[$doctor->id] = $doctor->name . ' (' . $doctor->specialty . ')';
        }

        return $options;
    }
}
