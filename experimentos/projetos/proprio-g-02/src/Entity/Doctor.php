<?php

declare(strict_types=1);

namespace Clinica\Entity;

final class Doctor
{
    public int $id;

    public string $name;

    public string $crm;

    public string $specialty;

    public array $weekdays = [];

    public static function fromRow(array $row): self
    {
        $doctor = new self();
        $doctor->id = (int) $row['id'];
        $doctor->name = (string) $row['nome'];
        $doctor->crm = (string) $row['crm'];
        $doctor->specialty = (string) $row['especialidade'];
        $doctor->weekdays = array_map('intval', array_filter(explode(',', (string) ($row['dias_semana'] ?? ''))));

        return $doctor;
    }

    public function attendsOn(int $weekday): bool
    {
        return in_array($weekday, $this->weekdays, true);
    }
}
