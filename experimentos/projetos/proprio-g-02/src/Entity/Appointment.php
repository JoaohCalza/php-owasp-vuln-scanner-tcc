<?php

declare(strict_types=1);

namespace Clinica\Entity;

use DateTimeImmutable;

final class Appointment
{
    public const STATUSES = ['agendada', 'confirmada', 'realizada', 'cancelada', 'falta'];

    public int $id;

    public int $patientId;

    public string $patientName;

    public int $doctorId;

    public string $doctorName;

    public string $startsAt;

    public int $durationMinutes;

    public string $status;

    public string $type;

    public ?string $notes;

    public static function fromRow(array $row): self
    {
        $appointment = new self();
        $appointment->id = (int) $row['id'];
        $appointment->patientId = (int) $row['paciente_id'];
        $appointment->patientName = (string) ($row['paciente_nome'] ?? '');
        $appointment->doctorId = (int) $row['medico_id'];
        $appointment->doctorName = (string) ($row['medico_nome'] ?? '');
        $appointment->startsAt = (string) $row['inicio'];
        $appointment->durationMinutes = (int) ($row['duracao_min'] ?? 20);
        $appointment->status = (string) $row['situacao'];
        $appointment->type = (string) ($row['tipo'] ?? 'consulta');
        $appointment->notes = $row['observacao'] ?? null;

        return $appointment;
    }

    public function start(): DateTimeImmutable
    {
        return new DateTimeImmutable($this->startsAt);
    }

    public function end(): DateTimeImmutable
    {
        return $this->start()->modify('+' . $this->durationMinutes . ' minutes');
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['agendada', 'confirmada'], true)
            && $this->start() > new DateTimeImmutable('+2 hours');
    }

    public function timeLabel(): string
    {
        return $this->start()->format('H:i') . ' - ' . $this->end()->format('H:i');
    }
}
